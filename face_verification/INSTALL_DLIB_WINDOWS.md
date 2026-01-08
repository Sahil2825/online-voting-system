# Installing dlib on Windows (Python 3.14)

## Problem
`dlib` (required by `face-recognition`) doesn't have pre-built wheels for Python 3.14 on Windows. You need to either:
1. Install Visual C++ Build Tools (Recommended)
2. Use Python 3.11 or 3.12 (Easier)

## Solution 1: Install Visual C++ Build Tools (For Python 3.14)

1. **Download Visual Studio Build Tools:**
   - Visit: https://visualstudio.microsoft.com/downloads/
   - Scroll down to "Tools for Visual Studio"
   - Download "Build Tools for Visual Studio 2022"

2. **Install Build Tools:**
   - Run the installer
   - Select "C++ build tools" workload
   - Check "Desktop development with C++"
   - Click Install (this may take 15-30 minutes)

3. **Install dlib:**
   ```bash
   pip install dlib
   pip install face-recognition
   ```

## Solution 2: Use Python 3.11 or 3.12 (Easier)

Python 3.11/3.12 have pre-built dlib wheels available.

1. **Download Python 3.12:**
   - Visit: https://www.python.org/downloads/
   - Download Python 3.12.x

2. **Install Python 3.12:**
   - Run installer
   - Check "Add Python to PATH"
   - Install

3. **Install dependencies:**
   ```bash
   cd C:\xampp\htdocs\secure-online-voting\face_verification
   python -m pip install --upgrade pip
   pip install -r requirements.txt
   ```

## Solution 3: Try Pre-built Wheel from Unofficial Source

```bash
# Try this repository that maintains Windows wheels
pip install --find-links https://github.com/z-mahmud22/Dlib_face_recognition_library/releases dlib face-recognition
```

## Quick Test After Installation

```bash
python -c "import dlib; print('dlib installed successfully!')"
python -c "import face_recognition; print('face-recognition installed successfully!')"
```

## Recommended Approach

**For College Project**: Use **Solution 2** (Python 3.12) - it's the fastest and easiest. Python 3.12 is fully compatible with all the code we've written.

---

**Note**: If you continue with Python 3.14, you MUST install Visual C++ Build Tools (Solution 1) for dlib to compile from source.

