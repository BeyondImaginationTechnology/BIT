import bpy
import struct
import math
import subprocess
import os

audio_mp3 = r"C:\Users\Greg\Documents\BIT\frontend\web\dailybreath\assets\audio\voice-tests\chris-isaiah26-andrew.mp3"
raw_audio = r"C:\Users\Greg\.gemini\antigravity\brain\99dac530-9335-40d0-b73f-9a772add20c0\audio_16k.raw"

# 1. Convert MP3 to 16kHz mono raw PCM using ffmpeg
subprocess.run([
    "ffmpeg", "-y", "-i", audio_mp3,
    "-f", "s16le", "-ac", "1", "-ar", "16000",
    raw_audio
], check=True, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)

with open(raw_audio, "rb") as f:
    raw_bytes = f.read()

samples = struct.unpack(f"<{len(raw_bytes)//2}h", raw_bytes)
rate = 16000
fps = 12
spf = int(rate / fps) # samples per frame (1333)
total_frames = 185

energies = []
for i in range(total_frames):
    start = i * spf
    end = min(len(samples), (i + 1) * spf)
    if start >= len(samples):
        energies.append(0.0)
    else:
        chunk = samples[start:end]
        rms = math.sqrt(sum(s * s for s in chunk) / len(chunk))
        energies.append(rms)

max_energy = max(energies) if energies else 1.0
norm_energies = [e / max_energy for e in energies]

# Smooth energies slightly (moving average 3 frames)
smoothed = []
for i in range(total_frames):
    window = norm_energies[max(0, i-1) : min(total_frames, i+2)]
    smoothed.append(sum(window) / len(window))

# 2. Get Chris Rigged Body and Shape Keys
body = bpy.data.objects.get("Chris_Rigged_Body")
if not body or not body.data.shape_keys:
    raise RuntimeError("Chris_Rigged_Body or shape_keys not found")

sk = body.data.shape_keys
if sk.animation_data:
    sk.animation_data_clear()

# Ensure we have our target key blocks
kb_open = sk.key_blocks.get("Mouth_Open")
kb_aa = sk.key_blocks.get("Mouth_AA")
kb_oh = sk.key_blocks.get("Mouth_OH")
kb_ee = sk.key_blocks.get("Mouth_EE")
kb_mbp = sk.key_blocks.get("Mouth_MBP")
kb_fv = sk.key_blocks.get("Mouth_FV")

silence_thresh = 0.08

# Generate keyframes
viseme_cycle = [
    (kb_open, 0.7, kb_aa, 0.4),
    (kb_open, 0.5, kb_ee, 0.5),
    (kb_open, 0.8, kb_oh, 0.6),
    (kb_open, 0.4, kb_fv, 0.3),
    (kb_open, 0.6, kb_aa, 0.5),
]

syllable_count = 0
was_silent = True

for f in range(1, total_frames + 1):
    val = smoothed[f - 1]
    
    # Reset all visemes to 0 for this frame
    for kb in [kb_open, kb_aa, kb_oh, kb_ee, kb_mbp, kb_fv]:
        if kb:
            kb.value = 0.0
            
    if val < silence_thresh:
        was_silent = True
    else:
        if was_silent:
            syllable_count += 1
            was_silent = False
        
        # Scale strength with loudness
        strength = min(1.0, (val - silence_thresh) / (0.6 - silence_thresh))
        
        # Viseme pattern based on syllable count and frame rhythm
        pattern_idx = (syllable_count + f // 2) % len(viseme_cycle)
        primary_kb, p_weight, secondary_kb, s_weight = viseme_cycle[pattern_idx]
        
        if primary_kb:
            primary_kb.value = round(strength * p_weight, 3)
        if secondary_kb:
            secondary_kb.value = round(strength * s_weight, 3)
            
    # Keyframe each shape key
    for kb in [kb_open, kb_aa, kb_oh, kb_ee, kb_mbp, kb_fv]:
        if kb:
            kb.keyframe_insert(data_path="value", frame=f)

print(f"Generated lip-sync keyframes for frames 1 to {total_frames} on Chris_Rigged_Body!")
