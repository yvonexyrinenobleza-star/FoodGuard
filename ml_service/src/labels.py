"""FoodGuard freshness label normalization shared by training and inference."""
from pathlib import Path

CLASS_NAMES = ["Fresh", "Near Expiry", "Spoiled"]


def freshness_from_name(name: str) -> str | None:
    token = " ".join(name.lower().replace("_", " ").replace("-", " ").split())
    words = set(token.replace("(", " ").replace(")", " ").split())
    # Test the more specific middle class before the generic 'fresh' token.
    if ("semi" in words and "fresh" in words) or "expiry" in words or "expired" in words:
        return "Near Expiry"
    if "rotten" in words or "spoiled" in words or "spoilt" in words:
        return "Spoiled"
    if "fresh" in words:
        return "Fresh"
    return None


def find_labeled_images(root: Path):
    """Find images under folders whose names contain a recognized freshness label."""
    allowed = {".jpg", ".jpeg", ".png", ".webp", ".bmp"}
    for path in root.rglob("*"):
        if path.is_file() and path.suffix.lower() in allowed:
            label = next((freshness_from_name(p.name) for p in path.parents if p != root and freshness_from_name(p.name)), None)
            if label:
                yield path, label
