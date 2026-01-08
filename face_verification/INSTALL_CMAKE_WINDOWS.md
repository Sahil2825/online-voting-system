# Installing CMake for dlib (Python 3.14)

## Quick Install Steps

### Step 1: Download CMake
1. Visit: https://cmake.org/download/
2. Scroll to "Platform" → "Windows x64 Installer"
3. Download: `cmake-3.xx.x-windows-x86_64.msi` (latest version)

### Step 2: Install CMake
1. Run the installer
2. **IMPORTANT**: Check "Add CMake to system PATH" during installation
3. Click Install

### Step 3: Verify Installation
Open a NEW terminal and run:
```bash
cmake --version
```

You should see: `cmake version 3.xx.x`

### Step 4: Install Visual C++ Build Tools (Also Required!)
CMake alone is not enough. You also need:
1. Download: https://visualstudio.microsoft.com/downloads/
2. Get "Build Tools for Visual Studio 2022"
3. Install "C++ build tools" workload
4. This takes 15-30 minutes

### Step 5: Install dlib
After installing both CMake and Build Tools:
```bash
cd C:\xampp\htdocs\secure-online-voting\face_verification
pip install dlib face-recognition
```

**Total Setup Time**: ~45 minutes

---

## ⚠️ Alternative: Use Python 3.12 (Much Easier!)

Instead of installing CMake + Build Tools, you can:
1. Download Python 3.12: https://www.python.org/downloads/
2. Install it (check "Add to PATH")
3. Run: `pip install -r requirements.txt`
4. Done in 5 minutes! ✅

**Python 3.12 has pre-built dlib wheels - no compilation needed!**

