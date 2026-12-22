import io
import os
import timm
import torch
import torch.nn as nn
from torchvision import transforms
from PIL import Image
from fastapi import FastAPI, UploadFile, File, HTTPException
from fastapi.middleware.cors import CORSMiddleware

app = FastAPI(title="HydraVision ML Service - DenseNet-121")

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

DEVICE = torch.device("cpu")
MODEL_PATH = os.path.join(os.path.dirname(__file__), "models", "hydravision_densenet121.pth")
CLASS_NAMES = ["Kering", "Terhidrasi"]  # 0 = Dry, 1 = Hydrated (urutan saat pelatihan)


class HydraNet(nn.Module):
    """DenseNet-121 dengan lapisan klasifikasi khusus HydraVision."""

    def __init__(self):
        super().__init__()
        self.backbone = timm.create_model("densenet121", pretrained=False, num_classes=0)
        self.dense = nn.Linear(self.backbone.num_features, 256)
        self.dropout = nn.Dropout(0.5)
        self.classifier = nn.Linear(256, len(CLASS_NAMES))

    def forward(self, x):
        x = self.backbone(x)
        x = torch.relu(self.dense(x))
        x = self.dropout(x)
        return self.classifier(x)


# Foto langsung diubah ke 224x224 (tanpa menjaga rasio), sama seperti saat pelatihan
transform = transforms.Compose([
    transforms.Resize((224, 224)),
    transforms.ToTensor(),
    transforms.Normalize(
        mean=[0.485, 0.456, 0.406],
        std=[0.229, 0.224, 0.225]
    ),
])

# Initialize model
print(f"[ml-service] Loading DenseNet-121 model from {MODEL_PATH}...")
model = HydraNet()

# Tanpa bobot, model hanya akan menebak acak. Lebih baik service gagal start.
if not os.path.exists(MODEL_PATH):
    raise RuntimeError(f"[ml-service] File model tidak ditemukan: {MODEL_PATH}")

# weights_only=True: hanya membaca bobot, kode di dalam file tidak ikut dijalankan
state_dict = torch.load(MODEL_PATH, map_location=DEVICE, weights_only=True)
model.load_state_dict(state_dict, strict=True)
model.to(DEVICE)
model.eval()
print("[ml-service] DenseNet-121 weights successfully loaded and model set to eval mode!")

@app.get("/health")
def health_check():
    return {
        "status": "ok",
        "model": "densenet121",
        "device": str(DEVICE),
        "classes": CLASS_NAMES
    }

@app.post("/predict")
async def predict(file: UploadFile = File(...)):
    try:
        contents = await file.read()
        if not contents:
            raise HTTPException(status_code=422, detail="File kosong.")

        try:
            image = Image.open(io.BytesIO(contents)).convert("RGB")
        except Exception:
            raise HTTPException(status_code=422, detail="Foto tidak dapat dibaca atau rusak.")

        tensor = transform(image).unsqueeze(0).to(DEVICE)

        with torch.no_grad():
            outputs = model(tensor)
            probabilities = torch.softmax(outputs, dim=1)[0]
            confidence_val, predicted_idx = torch.max(probabilities, 0)

        label = CLASS_NAMES[predicted_idx.item()]
        confidence = int(round(confidence_val.item() * 100))

        prob_dict = {
            CLASS_NAMES[i]: round(probabilities[i].item() * 100, 2)
            for i in range(len(CLASS_NAMES))
        }

        return {
            "label": label,
            "confidence": confidence,
            "probabilities": prob_dict,
            "model_version": "DenseNet-121"
        }
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"Gagal melakukan klasifikasi: {str(e)}")
