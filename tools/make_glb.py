"""Generate the SolarMall consult 3D home as a compact GLB (illustration).
Units: metres, y up, house front faces +z. One merged mesh per material.
Material extras.kind drives the procedural shading in js/home3d.js."""
import json, math, struct, sys
import numpy as np

MATS = {}  # name -> dict(base, kind, rough, verts list)
def mat(name, base, kind=0, rough=0.8):
    if name not in MATS:
        MATS[name] = dict(base=base, kind=kind, rough=rough, P=[], N=[], U=[], I=[])
    return name

# ---------- materials ----------
mat('wall', [0.9, 0.85, 0.76], 1, 0.9)
mat('wall_trim', [0.80, 0.77, 0.72], 1, 0.9)
mat('wall_grey', [0.72, 0.71, 0.69], 1, 0.95)
mat('roof_tile', [0.62, 0.25, 0.16], 2, 0.6)
mat('fascia', [0.95, 0.95, 0.93], 0, 0.7)
mat('pv', [0.06, 0.10, 0.22], 3, 0.15)
mat('alu', [0.75, 0.77, 0.80], 0, 0.35)
for g in ['glass_living', 'glass_kitchen', 'glass_bed1', 'glass_bed2', 'glass_stair', 'glass_nb']:
    mat(g, [0.16, 0.22, 0.28], 4, 0.05)
mat('frame', [0.22, 0.22, 0.23], 0, 0.5)
mat('door', [0.42, 0.25, 0.14], 0, 0.7)
mat('grass', [0.27, 0.46, 0.17], 5, 1.0)
mat('asphalt', [0.20, 0.20, 0.21], 6, 0.95)
mat('pave', [0.70, 0.68, 0.64], 1, 0.95)
mat('gate', [0.15, 0.16, 0.17], 0, 0.45)
mat('inverter', [0.94, 0.95, 0.96], 0, 0.35)
mat('inv_screen', [0.05, 0.12, 0.20], 8, 0.2)
mat('battery', [0.86, 0.88, 0.90], 0, 0.4)
mat('bat_led', [0.15, 0.85, 0.45], 8, 0.2)
mat('conduit', [0.82, 0.83, 0.84], 0, 0.6)
mat('leaf', [0.20, 0.42, 0.16], 7, 0.9)
mat('palm', [0.30, 0.50, 0.18], 7, 0.9)
mat('trunk', [0.42, 0.32, 0.22], 0, 0.95)
mat('pole', [0.55, 0.55, 0.55], 1, 0.9)
mat('wire', [0.08, 0.08, 0.08], 0, 0.9)
mat('lamp', [1.0, 0.92, 0.75], 8, 0.2)
mat('nb_wall', [0.86, 0.82, 0.74], 1, 0.95)
mat('nb_wall2', [0.78, 0.84, 0.86], 1, 0.95)
mat('nb_roof', [0.33, 0.36, 0.42], 0, 0.6)
mat('car', [0.62, 0.08, 0.08], 0, 0.3)
mat('tyre', [0.06, 0.06, 0.06], 0, 0.9)

def T(tx=0, ty=0, tz=0):
    m = np.eye(4); m[:3, 3] = [tx, ty, tz]; return m
def Rx(a):
    c, s = math.cos(a), math.sin(a); m = np.eye(4); m[1, 1] = c; m[1, 2] = -s; m[2, 1] = s; m[2, 2] = c; return m
def Ry(a):
    c, s = math.cos(a), math.sin(a); m = np.eye(4); m[0, 0] = c; m[0, 2] = s; m[2, 0] = -s; m[2, 2] = c; return m
def Rz(a):
    c, s = math.cos(a), math.sin(a); m = np.eye(4); m[0, 0] = c; m[0, 1] = -s; m[1, 0] = s; m[1, 1] = c; return m

def add(name, P, N, U, I, M=None):
    m = MATS[name]; base = len(m['P'])
    P = np.array(P, dtype=np.float64); N = np.array(N, dtype=np.float64)
    if M is not None:
        P = (np.c_[P, np.ones(len(P))] @ M.T)[:, :3]
        R = M[:3, :3]; N = N @ np.linalg.inv(R).T
        N /= np.linalg.norm(N, axis=1, keepdims=True)
    m['P'] += P.tolist(); m['N'] += N.tolist(); m['U'] += U; m['I'] += [base + i for i in I]

FACES = [  # normal, u axis, v axis
    ((1, 0, 0), (0, 0, -1), (0, 1, 0)), ((-1, 0, 0), (0, 0, 1), (0, 1, 0)),
    ((0, 1, 0), (1, 0, 0), (0, 0, -1)), ((0, -1, 0), (1, 0, 0), (0, 0, 1)),
    ((0, 0, 1), (1, 0, 0), (0, 1, 0)), ((0, 0, -1), (-1, 0, 0), (0, 1, 0))]

def box(name, x0, y0, z0, x1, y1, z1, M=None, uvscale=1.0, skip=()):
    """Axis box from min to max corner (in local space when M is given). UVs in metres*uvscale."""
    c = np.array([(x0 + x1) / 2, (y0 + y1) / 2, (z0 + z1) / 2]); h = np.array([abs(x1 - x0) / 2, abs(y1 - y0) / 2, abs(z1 - z0) / 2])
    P, N, U, I = [], [], [], []
    for fi, (n, u, v) in enumerate(FACES):
        if fi in skip: continue
        n, u, v = map(np.array, (n, u, v))
        hu = abs(u @ h); hv = abs(v @ h); fc = c + n * abs(n @ h)
        b = len(P)
        for su, sv in ((-1, -1), (1, -1), (1, 1), (-1, 1)):
            P.append(fc + u * hu * su + v * hv * sv); N.append(n)
            U.append([(su + 1) / 2 * 2 * hu * uvscale, (sv + 1) / 2 * 2 * hv * uvscale])
        I += [b, b + 1, b + 2, b, b + 2, b + 3]
    add(name, P, N, U, I, M)

def quad(name, a, b, c, d, uv=((0, 0), (1, 0), (1, 1), (0, 1))):
    a, b, c, d = map(np.array, (a, b, c, d)); n = np.cross(b - a, d - a); n /= np.linalg.norm(n)
    add(name, [a, b, c, d], [n] * 4, [list(x) for x in uv], [0, 1, 2, 0, 2, 3])

def tri(name, a, b, c):
    a, b, c = map(np.array, (a, b, c)); n = np.cross(b - a, c - a); n /= np.linalg.norm(n)
    add(name, [a, b, c], [n] * 3, [[a[0], a[1]], [b[0], b[1]], [c[0], c[1]]], [0, 1, 2])

def cyl(name, x, y0, z, r, h, seg=8, M=None):
    P, N, U, I = [], [], [], []
    for i in range(seg):
        a0 = 2 * math.pi * i / seg; a1 = 2 * math.pi * (i + 1) / seg
        b = len(P)
        for a, yy in ((a0, y0), (a1, y0), (a1, y0 + h), (a0, y0 + h)):
            P.append([x + r * math.cos(a), yy, z + r * math.sin(a)]); N.append([math.cos(a), 0, math.sin(a)]); U.append([a * r, yy])
        I += [b, b + 1, b + 2, b, b + 2, b + 3]
    add(name, P, N, U, I, M)

def ico(name, cx, cy, cz, rx, ry, rz, seed=0):
    t = (1 + 5 ** .5) / 2
    V = [(-1, t, 0), (1, t, 0), (-1, -t, 0), (1, -t, 0), (0, -1, t), (0, 1, t), (0, -1, -t), (0, 1, -t), (t, 0, -1), (t, 0, 1), (-t, 0, -1), (-t, 0, 1)]
    F = [(0, 11, 5), (0, 5, 1), (0, 1, 7), (0, 7, 10), (0, 10, 11), (1, 5, 9), (5, 11, 4), (11, 10, 2), (10, 7, 6), (7, 1, 8), (3, 9, 4), (3, 4, 2), (3, 2, 6), (3, 6, 8), (3, 8, 9), (4, 9, 5), (2, 4, 11), (6, 2, 10), (8, 6, 7), (9, 8, 1)]
    rng = np.random.default_rng(seed)
    V = [np.array(v) / np.linalg.norm(v) * (1 + rng.uniform(-.12, .12)) for v in V]
    for f in F:  # flat shaded facets read well at this scale
        a, b, c = [np.array([cx + V[i][0] * rx, cy + V[i][1] * ry, cz + V[i][2] * rz]) for i in f]
        tri(name, a, b, c)

def seg(name, p0, p1, w):
    """Thin square beam between two points."""
    p0, p1 = np.array(p0, float), np.array(p1, float); d = p1 - p0; L = np.linalg.norm(d); d /= L
    up = np.array([0, 1, 0]) if abs(d[1]) < .9 else np.array([1, 0, 0])
    x = np.cross(up, d); x /= np.linalg.norm(x); y = np.cross(d, x)
    M = np.eye(4); M[:3, 0] = x; M[:3, 1] = y; M[:3, 2] = d; M[:3, 3] = p0
    box(name, -w / 2, -w / 2, 0, w / 2, w / 2, L, M)

# ---------- ground, street ----------
box('grass', -26, -0.2, -16, 26, 0, 7.4, uvscale=1)
box('pave', -26, -0.2, 7.4, 26, 0.12, 9.0)
box('asphalt', -26, -0.25, 9.0, 26, -0.02, 18)
box('pave', -26, -0.2, 18, 26, 0.12, 20)
box('pave', 2.2, 0, -1.0, 6.6, 0.04, 7.4)          # driveway
box('pave', -4.2, 0, 3.5, -2.2, 0.03, 7.4)          # front walk

# ---------- main house (2-storey concrete) ----------
box('wall', -6, 0, -4, 2, 3.0, 3.5)                  # ground floor
box('wall_trim', -6.15, 2.95, -4.15, 2.15, 3.15, 3.65)  # floor band / slab edge
box('wall', -6, 3.15, -3.5, 1.2, 5.9, 2.5)           # upper floor
box('wall_trim', -6.1, 5.85, -3.6, 1.3, 6.0, 2.6)
# balcony railing (front of upper floor, over ground-floor slab)
for x in np.arange(-5.9, 1.21, 0.45):
    box('frame', x - .03, 3.15, 3.44, x + .03, 4.15, 3.5)
box('frame', -6.0, 4.12, 3.4, 1.25, 4.2, 3.55)
# gable roof, ridge along x, front slope faces +z (south) with panels
rx0, rx1, eav_f, eav_b, ridge_z, ey, ry = -6.5, 1.7, 3.1, -4.1, -0.5, 5.95, 7.75
quad('roof_tile', (rx0, ey, eav_f), (rx1, ey, eav_f), (rx1, ry, ridge_z), (rx0, ry, ridge_z), uv=((0, 0), (8.2, 0), (8.2, 3.99), (0, 3.99)))
quad('roof_tile', (rx1, ey, eav_b), (rx0, ey, eav_b), (rx0, ry, ridge_z), (rx1, ry, ridge_z), uv=((0, 0), (8.2, 0), (8.2, 4.0), (0, 4.0)))
tri('wall', (1.2, 5.95, 2.5), (1.2, 5.95, -3.5), (1.2, 7.55, -0.5))
tri('wall', (-6, 5.95, -3.5), (-6, 5.95, 2.5), (-6, 7.55, -0.5))
seg('fascia', (rx0, ey - .02, eav_f), (rx1, ey - .02, eav_f), .16)
seg('fascia', (rx0, ry + .02, ridge_z), (rx1, ry + .02, ridge_z), .2)
seg('fascia', (rx1, ey, eav_f), (rx1, ry, ridge_z), .12); seg('fascia', (rx1, ey, eav_b), (rx1, ry, ridge_z), .12)
# roof panels: 2 rows x 3 landscape (2.28 x 1.13 m) on front slope
ang = math.atan2(ry - ey, eav_f - ridge_z)
anchors = {}
pv_centres = []
for r in range(2):
    for c in range(3):
        s0 = 0.55 + r * 1.2          # distance up the slope from the eave
        x0 = -5.55 + c * 2.36
        M = T(0, ey, eav_f) @ Rx(ang) @ T(0, 0.1, -s0)   # local: x along eave, z up-slope (negative), y out of roof
        box('pv', x0, 0, -1.13, x0 + 2.28, 0.04, 0, M, uvscale=1)
        box('alu', x0 - .02, -.05, -1.15, x0 + 2.3, 0.0, 0.02, M)
        p = (M @ np.array([x0 + 1.14, 0.06, -0.565, 1]))[:3]; pv_centres.append(p.tolist())

# windows (glass slightly proud of wall, dark frames)
def window(g, x0, y0, x1, y1, z, depth=0.06, face=1):
    box('frame', x0 - .07, y0 - .07, z - .02, x1 + .07, y1 + .07, z + depth)
    box(g, x0, y0, z + depth - .01, x1, y1, z + depth + .005)
    box('frame', (x0 + x1) / 2 - .025, y0, z + depth, (x0 + x1) / 2 + .025, y1, z + depth + .03)
    box('wall_trim', x0 - .12, y0 - .16, z, x1 + .12, y0 - .07, z + .14)   # sill
window('glass_living', -5.3, 0.9, -2.7, 2.4, 3.5)
window('glass_kitchen', -0.2, 1.1, 1.5, 2.3, 3.5)
box('door', -2.05, 0.03, 3.5, -0.75, 2.25, 3.58); box('frame', -2.12, 0.03, 3.48, -0.68, 2.32, 3.52)
box('gate', -0.95, 1.05, 3.57, -0.85, 1.2, 3.62)
window('glass_bed1', -5.3, 3.75, -3.2, 5.25, 2.5)
window('glass_bed2', -2.2, 3.75, 0.4, 5.25, 2.5)
# side window on upper right wall (faces +x)
box('frame', 1.18, 4.0, -2.4, 1.28, 5.0, -1.2); box('glass_stair', 1.27, 4.05, -2.35, 1.29, 4.95, -1.25)
# canopy over front door
box('wall_trim', -2.4, 2.45, 3.5, -0.4, 2.55, 4.3)

# ---------- carport with flat slab + tilted panels; utility wall ----------
box('wall_trim', 2.0, 2.95, -1.2, 6.9, 3.2, 3.9)
for cx, cz in ((6.6, 3.6), (6.6, -0.9)):
    box('wall', cx - .15, 0, cz - .15, cx + .15, 2.95, cz + .15)
for c in range(4):  # 4 portrait panels tilted 10 deg on carport roof
    x0 = 2.25 + c * 1.16
    M = T(0, 3.3, 3.55) @ Rx(-math.radians(10))
    box('pv', x0, 0.08, -2.28, x0 + 1.13, 0.12, 0, M)
    for v in (-2.0, -0.3):
        box('alu', x0 + .1, -0.1, v - .05, x0 + 1.03, 0.08, v + .05, M)
    p = (M @ np.array([x0 + .565, .14, -1.14, 1]))[:3]; pv_centres.append(p.tolist())
# hybrid inverter on house side wall (x = 2, faces +x), battery cabinet beside it
INV = (2.13, 1.55, 1.1)
box('inverter', 2.0, 1.15, 0.78, 2.24, 1.95, 1.42)
box('inv_screen', 2.24, 1.62, 0.95, 2.255, 1.78, 1.25)
BAT = (2.3, 0.6, 2.45)
box('battery', 2.0, 0.05, 2.1, 2.36, 1.25, 2.8)
for i in range(4):
    box('bat_led', 2.36, 0.35 + i * 0.18, 2.62, 2.375, 0.43 + i * 0.18, 2.74)
box('battery', 2.36, 0.05, 2.12, 2.38, 0.12, 2.78)
# conduits: roof -> wall -> inverter ; battery -> inverter ; inverter -> front facade
C1 = [(1.35, 5.98, 2.95), (1.85, 5.6, 2.95), (2.05, 3.25, 2.95), (2.05, 2.0, 1.9), (2.05, 1.95, 1.2)]
C2 = [(2.2, 1.25, 2.45), (2.08, 1.15, 1.2)]
C3 = [(2.05, 1.4, 0.8), (2.05, 2.7, 0.8), (2.05, 2.75, 3.55), (-2.4, 2.75, 3.56), (-4.0, 2.75, 3.56)]
C4 = [(-4.0, 2.75, 3.56), (-4.2, 3.6, 2.6)]
for path in (C1, C2, C3):
    for a, b in zip(path, path[1:]):
        seg('conduit', a, b, .045)

# ---------- fence, gate ----------
box('wall_grey', -11, 0, 7.15, 2.1, 1.35, 7.4); box('wall_grey', 6.7, 0, 7.15, 11, 1.35, 7.4)
for x in (-11, -4.4, -2.0, 2.1, 6.7, 11):
    box('wall_trim', x - .2, 0, 7.05, x + .2, 1.6, 7.5)
for x in np.arange(2.3, 6.6, .22):
    box('gate', x - .02, 0.1, 7.22, x + .02, 1.5, 7.27)
box('gate', 2.2, 1.45, 7.2, 6.6, 1.52, 7.3); box('gate', 2.2, 0.5, 7.2, 6.6, 0.56, 7.3)
box('wall_grey', -11.2, 0, -10, -10.9, 1.8, 7.4); box('wall_grey', 10.9, 0, -10, 11.2, 1.8, 7.4)

# ---------- car in carport ----------
box('car', 3.25, 0.35, -0.6, 5.6, 1.05, 3.2); box('car', 3.45, 1.0, 0.1, 5.4, 1.5, 2.2)
mat('glass_car', [0.1, 0.12, 0.14], 4, 0.05); box('glass_car', 3.5, 1.05, 2.18, 5.35, 1.45, 2.22)
for (x, z) in ((3.3, 0.0), (5.55, 0.0), (3.3, 2.6), (5.55, 2.6)):
    cyl('tyre', x, 0.0, z, 0.33, 0.25, 10, M=T(x, 0.33, z) @ Rz(math.pi / 2) @ T(-x, -0.12, -z))

# ---------- landscaping ----------
ico('leaf', -8.4, 4.2, 3.4, 2.4, 1.9, 2.4, 1); ico('leaf', -7.3, 3.7, 4.4, 1.6, 1.4, 1.6, 2)
cyl('trunk', -8.2, 0, 3.7, .22, 3.0, 8)
# coconut palm (curved trunk + fronds)
pts = [(9.4, 0, 1.6), (9.55, 2.5, 1.5), (9.85, 5.0, 1.3), (10.2, 7.2, 1.15)]
for a, b in zip(pts, pts[1:]): seg('trunk', a, b, .32)
top = np.array(pts[-1])
for i in range(9):
    yaw = i * 2 * math.pi / 9
    M = T(*top) @ Ry(yaw) @ Rx(math.radians(25 + (i % 3) * 12))
    box('palm', -0.35, -0.04, 0, 0.35, 0.04, 3.2, M)
for x in np.arange(-10.2, 1.6, 1.25):
    ico('leaf', x, 0.55, 6.5, .75, .6, .55, int(x * 7) % 97)

# ---------- utility pole, wires, street lamp ----------
cyl('pole', -9.4, 0, 8.4, .17, 8.6, 8)
box('pole', -10.6, 7.9, 8.3, -8.2, 8.05, 8.5)
seg('wire', (-10.4, 8.05, 8.4), (-26, 7.7, 8.4), .03); seg('wire', (-8.4, 8.05, 8.4), (-4, 7.9, 8.4), .03)
seg('wire', (-9.4, 7.85, 8.4), (-6.0, 2.9, 2.0), .03)
seg('pole', (-9.4, 6.4, 8.4), (-9.4, 6.7, 10.2), .09)
box('lamp', -9.68, 6.48, 9.85, -9.12, 6.62, 10.55)
LAMP = (-9.4, 6.4, 10.2)

# ---------- neighbours ----------
def neighbour(x0, x1, wallm, zf=2.8, h=5.6, roof=True):
    box(wallm, x0, 0, -6, x1, h, zf)
    if roof:
        quad('nb_roof', (x0 - .3, h, zf + .4), (x1 + .3, h, zf + .4), (x1 + .3, h + 1.6, -1.6), (x0 - .3, h + 1.6, -1.6))
        quad('nb_roof', (x1 + .3, h, -6.4), (x0 - .3, h, -6.4), (x0 - .3, h + 1.6, -1.6), (x1 + .3, h + 1.6, -1.6))
        tri(wallm, (x1, h, zf), (x1, h, -6), (x1, h + 1.6, -1.6)); tri(wallm, (x0, h, -6), (x0, h, zf), (x0, h + 1.6, -1.6))
    for wx in np.arange(x0 + 1.0, x1 - 1.2, 2.4):
        for wy in (1.0, 3.6):
            box('frame', wx - .06, wy - .06, zf, wx + 1.36, wy + 1.26, zf + .05)
            box('glass_nb', wx, wy, zf + .05, wx + 1.3, wy + 1.2, zf + .07)
neighbour(-21, -12.5, 'nb_wall'); neighbour(12.5, 21, 'nb_wall2', zf=2.2, h=3.3)
box('wall_grey', -26, 0, 20, 26, 2.2, 20.4)

# ---------- export ----------
order = list(MATS.keys())
bin_parts, bufviews, accessors, meshes, nodes, materials = [], [], [], [], [], []
off = 0
def push(arr, target):
    global off
    b = arr.tobytes(); pad = (-len(b)) % 4
    bin_parts.append(b + b'\0' * pad)
    bufviews.append(dict(buffer=0, byteOffset=off, byteLength=len(b), target=target)); off += len(b) + pad
    return len(bufviews) - 1
for name in order:
    m = MATS[name]
    if not m['I']: continue
    P = np.array(m['P'], np.float32); N = np.array(m['N'], np.float32); U = np.array(m['U'], np.float32)
    I = np.array(m['I'], np.uint16 if len(P) < 65536 else np.uint32)
    bp = push(P, 34962); bn = push(N, 34962); bu = push(U, 34962); bi = push(I, 34963)
    a0 = len(accessors)
    accessors += [dict(bufferView=bp, componentType=5126, count=len(P), type='VEC3', min=P.min(0).tolist(), max=P.max(0).tolist()),
                  dict(bufferView=bn, componentType=5126, count=len(N), type='VEC3'),
                  dict(bufferView=bu, componentType=5126, count=len(U), type='VEC2'),
                  dict(bufferView=bi, componentType=5123 if I.dtype == np.uint16 else 5125, count=len(I), type='SCALAR')]
    materials.append(dict(name=name, pbrMetallicRoughness=dict(baseColorFactor=m['base'] + [1], metallicFactor=0, roughnessFactor=m['rough']), extras=dict(kind=m['kind'])))
    meshes.append(dict(name=name, primitives=[dict(attributes=dict(POSITION=a0, NORMAL=a0 + 1, TEXCOORD_0=a0 + 2), indices=a0 + 3, material=len(materials) - 1)]))
    nodes.append(dict(name=name, mesh=len(meshes) - 1))
binb = b''.join(bin_parts)
pvc = np.array(pv_centres)
extras = dict(
    note='Illustration of a typical SolarMall hybrid install. Not a site design.',
    anchors=dict(pv=[-2.2, 6.95, 1.2], inv=list(INV), bat=[2.37, 0.75, 2.45], lamp=list(LAMP),
                 living=[-4.0, 1.65, 3.6], bed1=[-4.25, 4.5, 2.6], bed2=[-0.9, 4.5, 2.6], kitchen=[0.65, 1.7, 3.6]),
    paths=dict(roof=[pvc[1].tolist()] + C1, carport=[pvc[7].tolist(), (2.6, 3.05, 2.2), (2.05, 2.3, 1.6), C1[-1]],
               bat=[list(BAT)] + C2, house=C3, up=C4),
    camera=dict(target=[-0.3, 3.5, 1.0], dist=27.5, az=0.6, el=0.27))
gltf = dict(asset=dict(version='2.0', generator='SolarMall consult make_glb.py'), scene=0,
            scenes=[dict(nodes=list(range(len(nodes))), extras=extras)], nodes=nodes, meshes=meshes,
            materials=materials, accessors=accessors, bufferViews=bufviews, buffers=[dict(byteLength=len(binb))])
js = json.dumps(gltf, separators=(',', ':'), default=lambda o: [float(v) for v in o]).encode()
js += b' ' * ((-len(js)) % 4)
out = struct.pack('<III', 0x46546C67, 2, 12 + 8 + len(js) + 8 + len(binb)) + struct.pack('<II', len(js), 0x4E4F534A) + js + struct.pack('<II', len(binb), 0x004E4942) + binb
open(sys.argv[1], 'wb').write(out)
print('wrote', sys.argv[1], len(out), 'bytes;', len(meshes), 'materials;', sum(len(MATS[n]['I']) for n in order) // 3, 'triangles')
