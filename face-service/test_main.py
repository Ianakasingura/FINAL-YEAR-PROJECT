import unittest
import numpy as np
import base64
from fastapi.testclient import TestClient

# Import the app and normalization function from main
from main import app, normalize_embedding

client = TestClient(app)

class TestFaceService(unittest.TestCase):

    def test_embedding_normalization_produces_unit_length_vectors(self):
        # Generate random 512-d vector
        raw_vector = np.random.rand(512) * 10 - 5 # Values between -5 and 5
        
        normalized = normalize_embedding(raw_vector)
        
        # Calculate L2 norm
        norm = np.linalg.norm(normalized)
        
        # Assert norm is 1.0 (with small tolerance for floating point)
        self.assertAlmostEqual(norm, 1.0, places=5)
        
        # Test zero vector raises ValueError
        zero_vector = np.zeros(512)
        with self.assertRaises(ValueError):
            normalize_embedding(zero_vector)

    def test_analyze_endpoint_handles_invalid_image_gracefully(self):
        # Since we don't have a guaranteed face image on disk, we test error handling
        # A valid image with no face should not crash
        # Let's create a solid black image
        black_img = np.zeros((100, 100, 3), dtype=np.uint8)
        import cv2
        _, buffer = cv2.imencode('.jpg', black_img)
        b64_str = base64.b64encode(buffer).decode('utf-8')
        
        response = client.post("/analyze", json={
            "image": b64_str,
            "include_embedding": True
        })
        
        # Assuming the face-service returns 400 for no face detected or 200 with empty list
        # It should NOT be 500
        self.assertNotEqual(response.status_code, 500)
        
        if response.status_code == 200:
            data = response.json()
            # If it returns faces, it should be empty
            if 'faces' in data:
                self.assertEqual(len(data['faces']), 0)
        else:
            # Check detail message
            self.assertIn('detail', response.json())

if __name__ == '__main__':
    unittest.main()
