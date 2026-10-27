"""Shared settings for the site checks: site URL from the project's .env, browser location, output folder."""
import os
import sys
sys.stdout.reconfigure(encoding="utf-8")
import shutil
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
OUTPUT = ROOT / "tests" / "output"


def _dotenv():
    values = {}
    env_file = ROOT / ".env"
    if env_file.is_file():
        for line in env_file.read_text(encoding="utf-8").splitlines():
            line = line.strip()
            if line and not line.startswith("#") and "=" in line:
                key, value = line.split("=", 1)
                values[key.strip()] = value.strip().strip("'\"")
    return values


def site_url():
    """SITE_URL from the environment or .env, else http://SITE_HOST:SITE_PORT (default http://localhost:8080)."""
    env = {**_dotenv(), **{k: v for k, v in os.environ.items() if k.startswith("SITE_") and v}}
    url = env.get("SITE_URL") or f"http://{env.get('SITE_HOST') or 'localhost'}:{env.get('SITE_PORT') or '8080'}"
    return url.rstrip("/")


def browser():
    """Chromium-based browser for headless checks: BROWSER_PATH, else Edge or Chrome in their usual places."""
    candidates = [os.environ.get("BROWSER_PATH"), shutil.which("msedge"), shutil.which("chrome"),
                  shutil.which("google-chrome"), shutil.which("chromium")]
    for base in (os.environ.get("ProgramFiles(x86)"), os.environ.get("ProgramFiles"), os.environ.get("LOCALAPPDATA")):
        if base:
            candidates += [Path(base) / "Microsoft/Edge/Application/msedge.exe", Path(base) / "Google/Chrome/Application/chrome.exe"]
    candidates.append("/Applications/Google Chrome.app/Contents/MacOS/Google Chrome")
    for c in candidates:
        if c and Path(c).is_file():
            return str(c)
    raise SystemExit("No Edge/Chrome found. Set BROWSER_PATH to a Chromium-based browser executable.")
