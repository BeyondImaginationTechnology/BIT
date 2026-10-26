import bpy
import os
import shutil
import subprocess

blend_file = r"C:\Users\Greg\Documents\BIT\frontend\web\dailybreath\assets\videos\DB_Christian_StudyV20_Chris_Speaking_Test.blend"
audio_path = r"C:\Users\Greg\Documents\BIT\frontend\web\dailybreath\assets\audio\voice-tests\chris-isaiah26-andrew.mp3"
frames_dir = r"C:\Users\Greg\Documents\BIT\frontend\web\dailybreath\assets\videos\renders\chris_frames"
output_mp4 = r"C:\Users\Greg\Documents\BIT\frontend\web\dailybreath\assets\videos\chris_isaiah26_studio.mp4"

os.makedirs(frames_dir, exist_ok=True)

print("--- CONFIGURING CHRIS SCENE ---")
scene = bpy.context.scene

# 1. Setup VSE & Audio
if not scene.sequence_editor:
    scene.sequence_editor_create()

se = scene.sequence_editor
for s in list(se.strips_all):
    se.strips.remove(s)

strip = se.strips.new_sound(name="chris_isaiah26", filepath=audio_path, channel=1, frame_start=1)
audio_duration_frames = 185
scene.frame_start = 1
scene.frame_end = audio_duration_frames
print(f"Sound strip added: {strip.name}, frame_end set to {scene.frame_end}")

# 2. Enable Cyclic on speaking and gesture actions so they loop across the full 15s
for action in bpy.data.actions:
    if action.name in ["Chris_Seated_Talking_6s", "Chris_Speaking_MouthAction"]:
        action.use_cyclic = True
        print(f"Action '{action.name}' use_cyclic set to True")

# 3. Configure Camera and Render Output
scene.render.fps = 12
scene.render.resolution_x = 960
scene.render.resolution_y = 540
scene.render.resolution_percentage = 100

# Set image settings to PNG for fast headless sequence rendering
scene.render.image_settings.file_format = 'PNG'
scene.render.image_settings.color_mode = 'RGB'
scene.render.filepath = os.path.join(frames_dir, "frame_")

print(f"Render frames output path pattern: {scene.render.filepath}####.png")
print(f"Resolution: {scene.render.resolution_x}x{scene.render.resolution_y} @ {scene.render.fps} fps")

# 4. Save main file so user has all changes saved in their open project
bpy.ops.wm.save_mainfile()
print("Saved blend file successfully!")

# 5. Render animation
print("--- STARTING ANIMATION RENDER (185 frames) ---")
bpy.ops.render.render(animation=True)
print("--- RENDER COMPLETE ---")

# 6. Mux with FFmpeg
ffmpeg_cmd = [
    "ffmpeg", "-y",
    "-r", "12",
    "-i", os.path.join(frames_dir, "frame_%04d.png"),
    "-i", audio_path,
    "-c:v", "libx264",
    "-pix_fmt", "yuv420p",
    "-c:a", "aac",
    "-b:a", "192k",
    "-shortest",
    output_mp4
]

print("Running FFmpeg muxing:", " ".join(ffmpeg_cmd))
res = subprocess.run(ffmpeg_cmd, capture_output=True, text=True)
if res.returncode == 0:
    print(f"Successfully generated: {output_mp4}")
    # Clean up frames
    try:
        shutil.rmtree(frames_dir)
        print("Cleaned up temporary frames.")
    except Exception as e:
        print(f"Warning: could not delete frames_dir: {e}")
else:
    print(f"FFmpeg error: {res.stderr}")
