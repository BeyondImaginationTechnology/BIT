import os
import sys
import importlib.util
import bpy

worker_dir = os.path.abspath(os.path.join(os.path.dirname(__file__), "dailybreath-tv-worker"))
spec = importlib.util.spec_from_file_location("render_chris_daily", os.path.join(worker_dir, "render-chris-daily.py"))
rcd = importlib.util.module_from_spec(spec)
spec.loader.exec_module(rcd)

audio_path = r"C:\Users\Greg\Documents\BIT\frontend\web\dailybreath\assets\audio\voice-tests\chris-isaiah26-andrew.mp3"
output_mp4 = r"C:\Users\Greg\Documents\BIT\frontend\web\dailybreath\assets\videos\chris_isaiah26_studio.mp4"

sys.argv = [
    "blender",
    "--",
    "--audio", audio_path,
    "--output", output_mp4,
    "--reference", "ISAIAH 26:3",
    "--passage", "You will keep whoever’s mind\nsteadfast in perfect peace,\nbecause he trusts in you.",
    "--fps", "12",
    "--width", "960",
    "--height", "540",
]
rcd.main()
bpy.ops.wm.save_mainfile()
print(f"Completed render and saved blend file: {output_mp4}")
