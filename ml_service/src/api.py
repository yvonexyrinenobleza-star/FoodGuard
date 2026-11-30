from pathlib import Path
from io import BytesIO
import torch
from torch import nn
from torchvision import models, transforms
from PIL import Image, UnidentifiedImageError
from fastapi import FastAPI, File, HTTPException, UploadFile
from fastapi.middleware.cors import CORSMiddleware

BASE = Path(__file__).resolve().parents[1]
MODEL_PATH = BASE / 'models' / 'foodguard_mobilenetv2.pth'
CLASSES = ['Fresh', 'Near Expiry', 'Spoiled']
app = FastAPI(title='FoodGuard ML API', version='1.0.0')
app.add_middleware(CORSMiddleware, allow_origins=['http://localhost', 'http://127.0.0.1'], allow_methods=['GET','POST'], allow_headers=['Content-Type'])
model = None
preprocess = transforms.Compose([transforms.Resize((224,224)), transforms.ToTensor(), transforms.Normalize([.485,.456,.406],[.229,.224,.225])])

@app.on_event('startup')
def load_model():
    global model
    if not MODEL_PATH.is_file():
        model = None
        return
    checkpoint = torch.load(MODEL_PATH, map_location='cpu', weights_only=True)
    if checkpoint.get('classes') != CLASSES:
        raise RuntimeError('Model class labels do not match the FoodGuard API.')
    net = models.mobilenet_v2(weights=None)
    net.classifier[1] = nn.Linear(net.last_channel, len(CLASSES))
    net.load_state_dict(checkpoint['state_dict'])
    net.eval(); model = net

@app.get('/health')
def health():
    return {'status':'ok', 'model_loaded': model is not None, 'classes': CLASSES}

@app.post('/predict')
async def predict(file: UploadFile = File(...)):
    if model is None: raise HTTPException(503, 'FoodGuard model is not trained yet. Train the model before enabling predictions.')
    raw = await file.read(5 * 1024 * 1024 + 1)
    if len(raw) > 5 * 1024 * 1024: raise HTTPException(413, 'Image must be 5 MB or smaller.')
    try:
        image = Image.open(BytesIO(raw))
        detected = (image.format or '').upper()
        image = image.convert('RGB')
    except (UnidentifiedImageError, OSError):
        raise HTTPException(400, 'The uploaded file is not a valid image.')
    declared = (file.content_type or '').split(';', 1)[0].strip().lower()
    allowed_declared = {'image/jpeg', 'image/jpg', 'image/png', 'image/webp', '', 'application/octet-stream'}
    if declared not in allowed_declared or detected not in {'JPEG', 'PNG', 'WEBP'}:
        raise HTTPException(415, 'Upload a JPG, PNG, or WEBP image.')
    with torch.no_grad():
        probabilities = torch.softmax(model(preprocess(image).unsqueeze(0)), dim=1)[0]
    index = int(probabilities.argmax())
    return {'class': CLASSES[index], 'confidence': round(float(probabilities[index]) * 100, 2), 'disclaimer': 'Visual model estimate only; it cannot establish that food is safe to eat.'}
