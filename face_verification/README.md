# Face Verification Microservice

## 📋 Overview

This Python Flask microservice provides **automatic face verification** for the Secure Online Voting System. It ensures that only the registered user can cast a vote by matching their face in the voting video with their registered face image.

## 🎯 Features

- **Automatic Face Encoding**: Extracts 128-dimensional face encodings from registration photos
- **Video Face Verification**: Analyzes voting videos and compares faces automatically
- **Threshold-Based Matching**: Configurable similarity threshold (default: 60%)
- **Automatic Rejection**: Votes are rejected if face doesn't match
- **Confidence Scoring**: Returns similarity percentage for admin monitoring

## 🛠️ Installation

### Prerequisites

- Python 3.8 or higher
- MySQL database (same as PHP backend)
- pip (Python package manager)

### Step 1: Install Python Dependencies

```bash
# Navigate to face_verification directory
cd face_verification

# Install required packages
pip install -r requirements.txt
```

**Note for Windows Users:**
- `dlib` (required by `face_recognition`) may need Visual C++ Build Tools
- If installation fails, download pre-built wheel from: https://github.com/z-mahmud22/Dlib_face_recognition_library
- Or install Visual Studio Build Tools: https://visualstudio.microsoft.com/downloads/

**Note for Linux/Mac Users:**
- Usually installs automatically
- If `dlib` fails, install: `sudo apt-get install cmake` (Linux) or `brew install cmake` (Mac)

### Step 2: Setup Database

Run the SQL script to create required tables:

```sql
-- Run this in your MySQL database
source face_verification/database_schema.sql
```

Or manually run the SQL commands from `database_schema.sql` in phpMyAdmin/MySQL client.

### Step 3: Configure Database Connection

Edit `app.py` and update the `DB_CONFIG` dictionary if your database credentials differ:

```python
DB_CONFIG = {
    'host': 'localhost',
    'user': 'root',
    'password': '',  # Your MySQL password
    'database': 'secure-online-voting'
}
```

### Step 4: Configure Flask API URL (PHP Side)

Edit `api/face_verification.php` and ensure the Flask API URL matches:

```php
define('FLASK_API_URL', 'http://localhost:5000');
```

If running on a different port or host, update accordingly.

## 🚀 Running the Service

### Start Flask Server

```bash
# Navigate to face_verification directory
cd face_verification

# Run Flask app
python app.py
```

You should see:
```
==================================================
FACE VERIFICATION MICROSERVICE
==================================================
Face Match Threshold: 0.6 (40.0% similarity required)
Starting server on http://localhost:5000
==================================================
```

### Test Health Endpoint

Open browser or use curl:
```bash
curl http://localhost:5000/health
```

Should return:
```json
{
  "status": "healthy",
  "service": "Face Verification Microservice",
  "timestamp": "2025-01-07T12:00:00"
}
```

## 📡 API Endpoints

### 1. Health Check
```
GET /health
```
Returns service status.

### 2. Register Face
```
POST /register-face
Content-Type: application/json

{
  "user_id": 1,
  "image_path": "/path/to/uploads/photo.jpg"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Face encoding stored successfully",
  "encoding_stored": true,
  "user_id": 1
}
```

### 3. Verify Face
```
POST /verify-face
Content-Type: application/json

{
  "user_id": 1,
  "video_path": "/path/to/uploads/videos/vote_1_123456.webm"
}
```

**Response:**
```json
{
  "verified": true,
  "confidence": 85.23,
  "distance": 0.1477,
  "message": "Face verified successfully! Similarity: 85.23%",
  "frames_analyzed": 10,
  "frames_with_face": 8,
  "threshold": 0.6
}
```

## ⚙️ Configuration

### Face Match Threshold

Edit `app.py` to adjust the threshold:

```python
FACE_MATCH_THRESHOLD = 0.6  # Lower = stricter
```

- **0.6** (default): Requires 40% similarity - balanced
- **0.5**: Requires 50% similarity - stricter
- **0.7**: Requires 30% similarity - more lenient

**Recommendation**: Start with 0.6, adjust based on testing.

## 🔄 Integration Flow

### Registration Flow
1. User uploads photo during registration
2. PHP calls `/register-face` API
3. Flask extracts face encoding
4. Encoding stored in `face_encodings` table

### Voting Flow
1. User records 6-10 second video
2. PHP uploads video and calls `/verify-face` API
3. Flask extracts frames, detects face, compares with stored encoding
4. If verified (similarity ≥ threshold): Vote allowed
5. If not verified: Vote automatically rejected

## 🐛 Troubleshooting

### Flask API Not Starting
- Check if port 5000 is already in use
- Change port in `app.py`: `app.run(port=5001)`
- Update `FLASK_API_URL` in PHP accordingly

### Face Not Detected
- Ensure photo has clear, front-facing face
- Good lighting in photo
- No sunglasses, masks, or heavy obstructions
- Minimum resolution: 200x200 pixels

### Verification Failing
- Check if face encoding exists in database
- Verify video has clear face visibility
- Adjust threshold if too strict/lenient
- Check Flask API logs for errors

### Database Connection Error
- Verify MySQL is running
- Check database credentials in `DB_CONFIG`
- Ensure `face_encodings` table exists

## 📊 Admin Dashboard

The admin dashboard shows:
- **Verification Status**: ✓ Verified or ✗ Failed
- **Confidence Score**: Similarity percentage (0-100%)
- **Verification Statistics**: Count of verified vs rejected votes

## 🔒 Security Notes

- Face encodings are stored as JSON strings (128-dimensional vectors)
- No actual images stored in database (only encodings)
- Videos stored for audit trail
- Automatic rejection prevents unauthorized voting
- Threshold-based matching prevents false positives

## 📝 Viva Questions & Answers

**Q: How does face verification work?**
A: We extract 128-dimensional face encodings using deep learning (dlib/face_recognition). These encodings capture facial features. During voting, we compare the video face encoding with the registered encoding using Euclidean distance.

**Q: What is the threshold?**
A: The threshold (0.6) means if face distance is ≤ 0.6, faces match. Lower distance = more similar. We convert to similarity percentage: (1 - distance) × 100.

**Q: Why Python Flask?**
A: Python has excellent face recognition libraries (face_recognition, OpenCV). Flask provides lightweight REST API. Microservice architecture allows independent scaling.

**Q: How do you handle multiple faces?**
A: We use the first detected face in registration photo. In video, we average encodings from all frames where face is detected for robustness.

**Q: What if face verification fails?**
A: Vote is automatically rejected. User sees error message. Admin can see rejection reason in dashboard. This prevents unauthorized voting.

## 📚 Technical Stack

- **Flask**: Web framework
- **face_recognition**: Face detection and encoding (dlib-based)
- **OpenCV**: Video processing and frame extraction
- **NumPy**: Numerical operations
- **MySQL**: Database storage

## 🎓 College Project Notes

- **Fully Automatic**: No manual admin intervention
- **Scalable**: Can handle thousands of votes
- **Secure**: Prevents unauthorized voting
- **Audit Trail**: All verification results logged
- **Production Ready**: Error handling, logging, validation

## 📞 Support

For issues:
1. Check Flask console logs
2. Verify database connection
3. Test API endpoints manually
4. Check PHP error logs
5. Ensure all dependencies installed

---

**Author**: Secure Online Voting System  
**Purpose**: College Project - Automatic Face Verification  
**Version**: 1.0.0

