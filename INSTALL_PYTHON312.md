# Quick Install Python 3.12 - Step by Step

## 🚀 Fastest Way to Install Python 3.12

### Option 1: Direct Download Link (Recommended)

1. **Click this link to download Python 3.12.8 (latest stable):**
   - https://www.python.org/ftp/python/3.12.8/python-3.12.8-amd64.exe

2. **Run the installer:**
   - ✅ Check "Add python.exe to PATH" (VERY IMPORTANT!)
   - Click "Install Now"
   - Wait for installation (2-3 minutes)

3. **Verify installation:**
   - Open a NEW Command Prompt or PowerShell
   - Run: `python --version`
   - Should show: `Python 3.12.x`

4. **Install dependencies:**
   ```bash
   cd C:\xampp\htdocs\secure-online-voting\face_verification
   python -m pip install --upgrade pip
   pip install -r requirements.txt
   ```

---

### Option 2: Using Python Launcher

After installing Python 3.12, you can use:
- `py -3.12` to specifically use Python 3.12
- `py -3.14` to use Python 3.14 (if needed later)

This way both versions can coexist!

---

### Troubleshooting

**If "python --version" still shows 3.14:**
- Close and reopen terminal
- Try: `py -3.12 --version`
- Or: `python3.12 --version`

**If PATH not working:**
1. Find Python 3.12 installation (usually: `C:\Users\YourName\AppData\Local\Programs\Python\Python312\`)
2. Add to PATH manually:
   - Search "Environment Variables" in Windows
   - Edit PATH
   - Add: `C:\Users\YourName\AppData\Local\Programs\Python\Python312\`
   - Add: `C:\Users\YourName\AppData\Local\Programs\Python\Python312\Scripts\`

