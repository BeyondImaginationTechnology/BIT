"""
Beyond Ghost Stories — EP01: "The Midnight Detention"
Blender Studio Scene Blocking Script
Run inside Blender Scripting tab or via: blender -b -P build_ep01_blender.py
"""
import bpy

# Clear default scene
bpy.ops.object.select_all(action='SELECT')
bpy.ops.object.delete(use_global=False)

# World lighting (moody midnight purple-indigo)
world = bpy.context.scene.world
world.use_nodes = True
bg = world.node_tree.nodes.get('Background')
if bg:
    bg.inputs[0].default_value = (0.02, 0.015, 0.05, 1.0)
    bg.inputs[1].default_value = 0.6

# Floor (Room 304 + Hallway)
bpy.ops.mesh.primitive_plane_add(size=24, location=(0, 0, 0))
floor = bpy.context.active_object
floor.name = "Room304_Floor"

# Overhead Swinging Bulb Light
bpy.ops.object.light_add(type='POINT', location=(0, 3.2, 0))
bulb = bpy.context.active_object
bulb.name = "Overhead_Bulb"
bulb.data.energy = 120
bulb.data.color = (1.0, 0.85, 0.65)

# Janitor Ghost Placeholder (Glowing Blue Capsule)
bpy.ops.mesh.primitive_uv_sphere_add(radius=0.45, location=(0, 1.5, -3.5))
ghost = bpy.context.active_object
ghost.name = "Janitor_Ghost_Proxy"
mat = bpy.data.materials.new(name="Ghost_Glow")
mat.use_nodes = True
bsdf = mat.node_tree.nodes.get("Principled BSDF")
if bsdf:
    bsdf.inputs["Base Color"].default_value = (0.2, 0.6, 1.0, 1.0)
    if "Emission Color" in bsdf.inputs:
        bsdf.inputs["Emission Color"].default_value = (0.2, 0.7, 1.0, 1.0)
        bsdf.inputs["Emission Strength"].default_value = 4.0
ghost.data.materials.append(mat)

# Camera
bpy.ops.object.camera_add(location=(0, 1.4, 5.5), rotation=(1.45, 0, 0))
cam = bpy.context.active_object
cam.name = "EP01_Main_Camera"
bpy.context.scene.camera = cam

print("EP01 Blender blocking scene created successfully.")
