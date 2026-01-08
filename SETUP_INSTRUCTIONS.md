# 🚀 Complete Setup Instructions - Face Verification System

## 📋 Prerequisites

1. **XAMPP/WAMP** installed and running (Apache + MySQL)
2. **Python 3.8+** installed
3. **pip** (Python package manager)
4. **Code Editor** (VS Code recommended)

## 🔧 Step-by-Step Installation

### Step 1: Database Setup

1. Open **phpMyAdmin** (http://localhost/phpmyadmin)
2. Select database: `secure-online-voting`
3. Run SQL script: `face_verification/database_schema.sql`
   - This creates `face_encodings` table
   - Adds verification columns to `votes_log` table

**OR** manually run:
```sql
CREATE TABLE IF NOT EXISTS `face_encodings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `encoding` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `votes_log` 
ADD COLUMN IF NOT EXISTS `face_verified` tinyint(1) DEFAULT 0,
ADD COLUMN IF NOT EXISTS `verification_confidence` decimal(5,2) DEFAULT 0.00,
ADD COLUMN IF NOT EXISTS `verification_distance` decimal(6,4) DEFAULT 1.0000,
ADD COLUMN IF NOT EXISTS `verification_message` text DEFAULT NULL;
```

### Step 2: Install Python Dependencies

**Windows:**
```bash
# Open Command Prompt or PowerShell
cd C:\xampp\htdocs\secure-online-voting\face_verification

# Install packages
pip install -r requirements.txt
```

**If dlib installation fails on Windows:**
1. Download pre-built wheel: https://github.com/z-mahmud22/Dlib_face_recognition_library
2. Or install Visual C++ Build Tools: https://visualstudio.microsoft.com/downloads/
3. Then retry: `pip install -r requirements.txt`

**Linux/Mac:**
```bash
cd /path/to/secure-online-voting/face_verification
pip install -r requirements.txt
```

**If dlib fails on Linux:**
```bash
sudo apt-get install cmake
pip install -r requirements.txt
```

### Step 3: Configure Database Connection

Edit `face_verification/app.py`:

```python
DB_CONFIG = {
    'host': 'localhost',
    'user': 'root',
    'password': '',  # Your MySQL password (usually empty for XAMPP)
    'database': 'secure-online-voting'
}
```

### Step 4: Start Flask API Server

**Open a new terminal/command prompt:**

```bash
cd C:\xampp\htdocs\secure-online-voting\face_verification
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
 * Running on http://0.0.0.0:5000
```

**Keep this terminal open!** The Flask server must be running for face verification to work.

### Step 5: Verify Setup

1. **Test Flask API:**
   - Open browser: http://localhost:5000/health
   - Should return JSON: `{"status": "healthy", ...}`

2. **Test PHP Integration:**
   - Open your voting system: http://localhost/secure-online-voting
   - Try registering a new user with a clear face photo
   - Check if face encoding is stored (check `face_encodings` table in phpMyAdmin)

## 🎯 Testing the System

### Test 1: Registration with Face
1. Register a new user
2. Upload a clear face photo (front-facing, good lighting)
3. Check `face_encodings` table - should have entry for new user

### Test 2: Voting with Face Verification
1. Login as registered user
2. Cast a vote (record 6-10 second video)
3. **If face matches**: Vote should be accepted
4. **If face doesn't match**: Vote should be rejected with error message

### Test 3: Admin Dashboard
1. Login as admin
2. Go to "Vote Audit Log"
3. Check "Face Verification" column - should show ✓ Verified or ✗ Failed
4. Check "Confidence" column - shows similarity percentage

## 🔍 Troubleshooting

### Problem: Flask API not starting
**Solution:**
- Check if port 5000 is in use
- Change port in `app.py`: `app.run(port=5001)`
- Update `FLASK_API_URL` in `api/face_verification.php`

### Problem: "No face detected"
**Solution:**
- Use clear, front-facing photo
- Good lighting
- No sunglasses/masks
- Minimum 200x200 pixels

### Problem: "Face verification failed"
**Solution:**
- Check if face encoding exists in database
- Ensure video has clear face
- Adjust threshold in `app.py` (try 0.7 for more lenient)

### Problem: Database connection error
**Solution:**
- Verify MySQL is running (XAMPP Control Panel)
- Check credentials in `app.py` DB_CONFIG
- Ensure database `secure-online-voting` exists

### Problem: PHP can't connect to Flask API
**Solution:**
- Ensure Flask server is running (Step 4)
- Check `FLASK_API_URL` in `api/face_verification.php`
- Test: http://localhost:5000/health in browser

## 📊 How It Works

1. **Registration:**
   - User uploads photo → PHP saves to `uploads/`
   - PHP calls Flask `/register-face` API
   - Flask extracts face encoding → Stores in `face_encodings` table

2. **Voting:**
   - User records video → PHP saves to `uploads/videos/`
   - PHP calls Flask `/verify-face` API
   - Flask extracts frames → Detects face → Compares with stored encoding
   - If match (similarity ≥ 60%): Vote allowed
   - If no match: Vote automatically rejected

3. **Admin Dashboard:**
   - Shows verification status for each vote
   - Displays confidence score (similarity %)
   - Statistics: Verified vs Rejected votes

## ⚙️ Configuration Options

### Adjust Face Match Threshold

Edit `face_verification/app.py`:
```python
FACE_MATCH_THRESHOLD = 0.6  # Default: 60% similarity required
```

- **0.5**: Stricter (50% similarity)
- **0.6**: Balanced (40% similarity) - **Recommended**
- **0.7**: More lenient (30% similarity)

### Change Flask Port

Edit `face_verification/app.py`:
```python
app.run(host='0.0.0.0', port=5001)  # Change 5000 to 5001
```

Update `api/face_verification.php`:
```php
define('FLASK_API_URL', 'http://localhost:5001');
```

## 🎓 For College Project / Viva

### Key Points to Explain:

1. **Why Face Verification?**
   - Prevents unauthorized voting
   - Ensures voter identity matches registered user
   - Fully automatic (no manual checking)

2. **How It Works:**
   - Face encoding: 128-dimensional vector (deep learning)
   - Video frame extraction: Analyzes multiple frames
   - Similarity comparison: Euclidean distance calculation
   - Threshold-based decision: Automatic accept/reject

3. **Technology Stack:**
   - Python Flask: REST API microservice
   - face_recognition: Face detection library (dlib-based)
   - OpenCV: Video processing
   - MySQL: Data storage

4. **Security Features:**
   - Automatic rejection if face doesn't match
   - Confidence scoring for transparency
   - Audit trail in database
   - No manual intervention needed

## 📝 File Structure

```
secure-online-voting/
├── face_verification/
│   ├── app.py                 # Flask API server
│   ├── requirements.txt      # Python dependencies
│   ├── database_schema.sql   # Database setup
│   └── README.md             # Detailed documentation
├── api/
│   ├── face_verification.php  # PHP helper functions
│   ├── register.php          # Updated with face encoding
│   └── vote.php              # Updated with face verification
├── admin/
│   └── dashboard.php         # Updated with verification status
└── SETUP_INSTRUCTIONS.md     # This file
```

## ✅ Checklist

- [ ] Database tables created (`face_encodings`, updated `votes_log`)
- [ ] Python dependencies installed
- [ ] Flask API server running on port 5000
- [ ] Health check works: http://localhost:5000/health
- [ ] Tested registration with face photo
- [ ] Tested voting with face verification
- [ ] Admin dashboard shows verification status
- [ ] All files in correct locations

## 🚨 Important Notes

1. **Flask server must be running** for face verification to work
2. **Keep terminal open** where Flask is running
3. **For production**, use process manager (PM2, supervisor) to keep Flask running
4. **Face photos must be clear** - front-facing, good lighting
5. **Videos must show face clearly** - 6-10 seconds recommended

## 📞 Need Help?

1. Check Flask console for errors
2. Check PHP error logs
3. Verify database connection
4. Test API endpoints manually
5. Review troubleshooting section above

---

**Ready to use!** Start Flask server and test the system. 🎉

