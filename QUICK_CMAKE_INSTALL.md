# Quick CMake Installation (5 minutes)

## Step 1: Download CMake
1. The download page should open automatically
2. Scroll to "Platform" → "Windows x86_64"
3. Click "Windows x64 Installer" (latest version, ~50 MB)

## Step 2: Install CMake
1. Run the installer
2. **CRITICAL**: Check "Add CMake to system PATH for all users" (or current user)
3. Click "Install"
4. Wait 1-2 minutes

## Step 3: Verify Installation
Close and reopen your terminal, then run:
```bash
cmake --version
```

Should show: `cmake version 3.xx.x`

## Step 4: Install dlib
After CMake is installed:
```bash
cd C:\xampp\htdocs\secure-online-voting\face_verification
py -3.12 -m pip install dlib face-recognition
```

**Note**: You'll also need Visual C++ Build Tools. But let's try with just CMake first - sometimes it works!

---

## Alternative: Use Pre-built dlib from Unofficial Source

If CMake installation is taking too long, try this:

```bash
py -3.12 -m pip install --find-links https://github.com/z-mahmud22/Dlib_face_recognition_library/releases dlib face-recognition
```

This might have pre-built wheels for Python 3.12.

