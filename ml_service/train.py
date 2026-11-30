"""Train a CPU-friendly MobileNetV2 freshness classifier.

Expected input: datasets/raw containing extracted dataset folders. The script only
uses images inside folders named with Fresh, Semi Fresh/Near Expiry, or Rotten/Spoiled.
It deliberately skips folders whose labels cannot be inferred safely.
"""
from __future__ import annotations
import argparse, json, hashlib
from collections import Counter
from pathlib import Path
import numpy as np
import torch
from torch import nn
from torch.utils.data import DataLoader, Dataset, Subset
from torchvision import models, transforms
from PIL import Image, UnidentifiedImageError
from sklearn.model_selection import train_test_split
from sklearn.metrics import classification_report, confusion_matrix
from src.labels import CLASS_NAMES, find_labeled_images

EXTS = {".jpg", ".jpeg", ".png", ".webp", ".bmp"}

class FoodImages(Dataset):
    def __init__(self, rows, transform): self.rows, self.transform = rows, transform
    def __len__(self): return len(self.rows)
    def __getitem__(self, i):
        path, label = self.rows[i]
        with Image.open(path) as im: image = im.convert("RGB")
        return self.transform(image), label

def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--data', default='datasets/raw')
    ap.add_argument('--epochs', type=int, default=8)
    ap.add_argument('--batch-size', type=int, default=16)
    ap.add_argument('--output', default='models/foodguard_mobilenetv2.pth')
    args = ap.parse_args()
    root = Path(args.data).resolve()
    if not root.exists(): raise SystemExit(f'Dataset folder not found: {root}')
    label_to_id = {n:i for i,n in enumerate(CLASS_NAMES)}
    rows = []
    bad = 0
    seen_hashes = {}
    duplicate_count = 0
    conflicting_hashes = set()
    for path, label in find_labeled_images(root):
        try:
            with Image.open(path) as im: im.verify()
            digest = hashlib.sha256(path.read_bytes()).hexdigest()
            numeric_label = label_to_id[label]
            if digest in seen_hashes:
                duplicate_count += 1
                if seen_hashes[digest][1] != numeric_label:
                    conflicting_hashes.add(digest)
                continue
            seen_hashes[digest] = (path, numeric_label)
        except (OSError, UnidentifiedImageError): bad += 1
    rows = [item for digest, item in seen_hashes.items() if digest not in conflicting_hashes]
    counts = Counter(CLASS_NAMES[y] for _,y in rows)
    print('Usable unique images:', len(rows), '| Corrupt skipped:', bad, '| Exact duplicates skipped:', duplicate_count, '| Conflicting duplicate groups skipped:', len(conflicting_hashes), '| Counts:', dict(counts))
    if len(rows) < 30 or len(counts) < 3 or min(counts.values()) < 10:
        raise SystemExit('Need at least 30 usable images and at least 10 images in each of Fresh, Near Expiry, and Spoiled. Inspect labels/dataset folders before training.')
    y = [label for _,label in rows]
    train_idx, holdout_idx = train_test_split(np.arange(len(rows)), test_size=.30, random_state=42, stratify=y)
    val_idx, test_idx = train_test_split(holdout_idx, test_size=.50, random_state=42, stratify=[y[i] for i in holdout_idx])
    train_tf = transforms.Compose([transforms.Resize((224,224)), transforms.RandomHorizontalFlip(), transforms.RandomRotation(10), transforms.ColorJitter(brightness=.12, contrast=.12, saturation=.10), transforms.ToTensor(), transforms.Normalize([.485,.456,.406],[.229,.224,.225])])
    eval_tf = transforms.Compose([transforms.Resize((224,224)), transforms.ToTensor(), transforms.Normalize([.485,.456,.406],[.229,.224,.225])])
    train_ds, val_ds = FoodImages(rows, train_tf), FoodImages(rows, eval_tf)
    train_loader = DataLoader(Subset(train_ds, train_idx), batch_size=args.batch_size, shuffle=True, num_workers=0)
    val_loader = DataLoader(Subset(val_ds, val_idx), batch_size=args.batch_size, shuffle=False, num_workers=0)
    test_loader = DataLoader(Subset(val_ds, test_idx), batch_size=args.batch_size, shuffle=False, num_workers=0)
    device = torch.device('cuda' if torch.cuda.is_available() else 'cpu')
    weights = models.MobileNet_V2_Weights.DEFAULT
    model = models.mobilenet_v2(weights=weights)
    for p in model.features.parameters(): p.requires_grad = False
    model.classifier[1] = nn.Linear(model.last_channel, len(CLASS_NAMES))
    model.to(device)

    resume_path = Path("models/foodguard_mobilenetv2_epoch1_backup.pth")
    if resume_path.exists():
        checkpoint = torch.load(resume_path, map_location=device, weights_only=True)
        if checkpoint.get("classes") != CLASS_NAMES:
            raise SystemExit("Checkpoint classes do not match current CLASS_NAMES.")
        model.load_state_dict(checkpoint["state_dict"])
        print("Loaded Epoch 1 checkpoint. Continuing with 2 additional epochs.")
    optimizer = torch.optim.AdamW(model.classifier.parameters(), lr=1e-3)
    criterion = nn.CrossEntropyLoss()
    best = float(checkpoint.get('validation_accuracy', 0.0)) if resume_path.exists() else 0.0
    output = Path(args.output); output.parent.mkdir(parents=True, exist_ok=True)
    for epoch in range(args.epochs):
        model.train(); running = 0.0
        for images, labels in train_loader:
            images, labels = images.to(device), labels.to(device)
            optimizer.zero_grad(); loss = criterion(model(images), labels); loss.backward(); optimizer.step(); running += loss.item()
        model.eval(); correct = total = 0; preds=[]; truth=[]
        with torch.no_grad():
            for images, labels in val_loader:
                logits = model(images.to(device)); predicted = logits.argmax(1).cpu()
                correct += int((predicted == labels).sum()); total += len(labels)
                preds.extend(predicted.tolist()); truth.extend(labels.tolist())
        accuracy = correct / max(total,1)
        print(f'Epoch {epoch+1}/{args.epochs} - loss={running/max(len(train_loader),1):.4f} - val_accuracy={accuracy:.4f}')
        if accuracy >= best:
            best = accuracy
            torch.save({'state_dict': model.state_dict(), 'classes': CLASS_NAMES, 'input_size': 224, 'validation_accuracy': best}, output)
            output.with_suffix('.metrics.json').write_text(json.dumps({'classes': CLASS_NAMES, 'validation_accuracy': best, 'classification_report': classification_report(truth,preds,target_names=CLASS_NAMES,zero_division=0,output_dict=True), 'confusion_matrix': confusion_matrix(truth,preds).tolist(), 'image_counts': dict(counts), 'corrupt_images_skipped': bad, 'exact_duplicates_skipped': duplicate_count, 'conflicting_duplicate_groups_skipped': len(conflicting_hashes)}, indent=2))
    checkpoint = torch.load(output, map_location=device, weights_only=True)
    model.load_state_dict(checkpoint['state_dict']); model.eval(); test_preds=[]; test_truth=[]
    with torch.no_grad():
        for images, labels in test_loader:
            test_preds.extend(model(images.to(device)).argmax(1).cpu().tolist()); test_truth.extend(labels.tolist())
    test_accuracy = float(np.mean(np.array(test_preds) == np.array(test_truth)))
    metrics_path = output.with_suffix('.metrics.json')
    metrics = json.loads(metrics_path.read_text())
    metrics['test_accuracy'] = test_accuracy
    metrics['test_classification_report'] = classification_report(test_truth,test_preds,target_names=CLASS_NAMES,zero_division=0,output_dict=True)
    metrics['test_confusion_matrix'] = confusion_matrix(test_truth,test_preds).tolist()
    metrics_path.write_text(json.dumps(metrics, indent=2))
    print(f'Best validation accuracy: {best:.4f}; independent test accuracy: {test_accuracy:.4f}; saved: {output}')
    print('Note: visual classification is not proof of food safety.')

if __name__ == '__main__': main()
