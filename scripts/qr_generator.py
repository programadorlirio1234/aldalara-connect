import sys
import qrcode
from PIL import Image  # For image manipulation, if needed

if len(sys.argv) < 3:
    print("Usage: python qr_generator.py <material_id> <qr_path>")
    sys.exit(1)

material_id = sys.argv[1]
qr_path = sys.argv[2]

# Data for QR: the material ID (can be extended to full URL if needed, e.g., f"http://localhost/materials.php?material_id={material_id}")
data = material_id

# Create QR code instance
qr = qrcode.QRCode(
    version=1,  # Controls the size of the QR code
    error_correction=qrcode.constants.ERROR_CORRECT_L,  # Low error correction for simplicity
    box_size=10,
    border=4,
)

qr.add_data(data)
qr.make(fit=True)

# Create an image from the QR Code instance
img = qr.make_image(fill_color="black", back_color="white")

# Save the image to the specified path
img.save(qr_path)

print(f"QR code generated and saved to {qr_path}")