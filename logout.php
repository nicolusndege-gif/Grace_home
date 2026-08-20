<?php
// Initialize session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user confirmed logout via query parameter
$isConfirmed = isset($_GET['confirm']) && $_GET['confirm'] === 'true';

if ($isConfirmed) {
    // 1. Unset all session variables
    $_SESSION = array();

    // 2. Clear the session cookie if it exists
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    // 3. Destroy the session completely
    session_destroy();

    // 4. Prevent caching so the user can't click "Back" in the browser
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Cache-Control: post-check=0, pre-check=0", false);
    header("Pragma: no-cache");

    // 5. Redirect back to index.php
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Signing Out...</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="logo.png">

    <!-- SweetAlert2, Three.js & FontAwesome -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --primary-red: #ff4757;
            --primary-red-hover: #ff6b81;
            --bg-dark: #0a0e17;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body, html {
            width: 100%;
            height: 100%;
            overflow: hidden;
            background-color: var(--bg-dark);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        /* 3D WebGL Canvas Layer */
        #webgl-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
        }

        /* SweetAlert2 Custom 3D Cartoon Theme Styling */
        .swal2-popup.cartoon-3d-popup {
            background: rgba(22, 27, 38, 0.85) !important;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 2px solid rgba(255, 255, 255, 0.12);
            border-radius: 28px !important;
            padding: 32px 24px !important;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.6), 0 0 40px rgba(255, 71, 87, 0.2) !important;
            z-index: 10 !important;
            animation: popupSpring 0.6s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
        }

        @keyframes popupSpring {
            0% { transform: scale(0.5) translateY(50px); opacity: 0; }
            100% { transform: scale(1) translateY(0); opacity: 1; }
        }

        .cartoon-3d-title {
            color: #ffffff !important;
            font-size: 26px !important;
            font-weight: 800 !important;
            letter-spacing: 0.5px;
            margin-top: 10px !important;
            text-shadow: 0 4px 12px rgba(0,0,0,0.5);
        }

        .cartoon-3d-text {
            color: #94a3b8 !important;
            font-size: 15px !important;
            font-weight: 500;
            margin-top: 8px !important;
        }

        .cartoon-confirm-btn {
            background: linear-gradient(135deg, #ff4757, #ff6b81) !important;
            border: none !important;
            border-radius: 14px !important;
            padding: 14px 28px !important;
            font-size: 15px !important;
            font-weight: 700 !important;
            color: #ffffff !important;
            box-shadow: 0 8px 20px rgba(255, 71, 87, 0.4), inset 0 2px 2px rgba(255, 255, 255, 0.3) !important;
            transition: all 0.25s ease !important;
            cursor: pointer;
        }

        .cartoon-confirm-btn:hover {
            transform: translateY(-2px) scale(1.03) !important;
            box-shadow: 0 12px 25px rgba(255, 71, 87, 0.6), inset 0 2px 2px rgba(255, 255, 255, 0.4) !important;
        }

        .cartoon-cancel-btn {
            background: rgba(255, 255, 255, 0.08) !important;
            border: 1px solid rgba(255, 255, 255, 0.15) !important;
            border-radius: 14px !important;
            padding: 14px 28px !important;
            font-size: 15px !important;
            font-weight: 600 !important;
            color: #cbd5e1 !important;
            transition: all 0.25s ease !important;
            cursor: pointer;
        }

        .cartoon-cancel-btn:hover {
            background: rgba(255, 255, 255, 0.15) !important;
            color: #ffffff !important;
            transform: translateY(-2px) !important;
        }

        /* Floating Badge Accent */
        .badge-3d-avatar {
            width: 80px;
            height: 80px;
            margin: 0 auto 10px auto;
            background: linear-gradient(135deg, #ff4757, #2ed573);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            color: white;
            box-shadow: 0 10px 25px rgba(255, 71, 87, 0.4);
            animation: avatarFloat 3s ease-in-out infinite;
        }

        @keyframes avatarFloat {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-8px) rotate(5deg); }
        }
    </style>
</head>
<body>

<!-- Three.js Canvas Container -->
<div id="webgl-container"></div>

<script>
    // --- 3D Cartoon Scene Setup (Three.js) ---
    let scene, camera, renderer;
    let mainGroup, padlockBody, padlockShackle, orbitalRing, floatingSpheres = [];
    let isAccelerating = false;
    let mouseX = 0, mouseY = 0;

    function init3D() {
        const container = document.getElementById('webgl-container');

        // Scene & Camera
        scene = new THREE.Scene();
        scene.fog = new THREE.FogExp2(0x0a0e17, 0.035);

        camera = new THREE.PerspectiveCamera(60, window.innerWidth / window.innerHeight, 0.1, 1000);
        camera.position.z = 7;

        // Renderer
        renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
        renderer.setSize(window.innerWidth, window.innerHeight);
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        container.appendChild(renderer.domElement);

        // Lighting (Toon/Cartoon Vibrant Setup)
        const ambientLight = new THREE.AmbientLight(0xffffff, 0.7);
        scene.add(ambientLight);

        const dirLight1 = new THREE.DirectionalLight(0xff4757, 1.5);
        dirLight1.position.set(5, 8, 5);
        scene.add(dirLight1);

        const dirLight2 = new THREE.DirectionalLight(0x70a1ff, 1.2);
        dirLight2.position.set(-5, -5, -2);
        scene.add(dirLight2);

        // Main 3D Group
        mainGroup = new THREE.Group();
        scene.add(mainGroup);

        // Construct 3D Cartoon Padlock
        const toonMaterialRed = new THREE.MeshToonMaterial({ color: 0xff4757 });
        const toonMaterialGold = new THREE.MeshToonMaterial({ color: 0xeccc68 });
        const toonMaterialDark = new THREE.MeshToonMaterial({ color: 0x2f3542 });

        // Padlock Body
        const bodyGeo = new THREE.BoxGeometry(1.8, 1.5, 0.9);
        // Rounded corners visually simulated
        padlockBody = new THREE.Mesh(bodyGeo, toonMaterialRed);
        padlockBody.position.y = -0.4;
        mainGroup.add(padlockBody);

        // Keyhole
        const keyholeGeo = new THREE.CylinderGeometry(0.15, 0.15, 0.92, 16);
        const keyhole = new THREE.Mesh(keyholeGeo, toonMaterialDark);
        keyhole.rotation.x = Math.PI / 2;
        keyhole.position.set(0, -0.4, 0.02);
        mainGroup.add(keyhole);

        // Padlock Shackle
        const shackleGeo = new THREE.TorusGeometry(0.65, 0.18, 16, 32, Math.PI);
        padlockShackle = new THREE.Mesh(shackleGeo, toonMaterialGold);
        padlockShackle.position.set(0, 0.35, 0);
        mainGroup.add(padlockShackle);

        // Orbital Ring around Padlock
        const ringGeo = new THREE.TorusGeometry(2.2, 0.05, 16, 100);
        orbitalRing = new THREE.Mesh(ringGeo, toonMaterialGold);
        orbitalRing.rotation.x = Math.PI / 3;
        mainGroup.add(orbitalRing);

        // Floating Cartoon Spheres Background
        const sphereGeo = new THREE.SphereGeometry(0.15, 16, 16);
        const colors = [0xff4757, 0x2ed573, 0x70a1ff, 0xeccc68, 0xffa502];

        for (let i = 0; i < 45; i++) {
            const mat = new THREE.MeshToonMaterial({
                color: colors[Math.floor(Math.random() * colors.length)]
            });
            const mesh = new THREE.Mesh(sphereGeo, mat);

            mesh.position.set(
                (Math.random() - 0.5) * 14,
                (Math.random() - 0.5) * 10,
                (Math.random() - 0.5) * 10
            );

            const scale = Math.random() * 0.8 + 0.4;
            mesh.scale.set(scale, scale, scale);

            mesh.userData = {
                speedY: Math.random() * 0.008 + 0.003,
                rotSpeed: Math.random() * 0.02
            };

            floatingSpheres.push(mesh);
            scene.add(mesh);
        }

        // Event Listeners
        window.addEventListener('resize', onWindowResize);
        document.addEventListener('mousemove', onMouseMove);

        // Start Animation
        animate();
    }

    function onMouseMove(e) {
        mouseX = (e.clientX / window.innerWidth - 0.5) * 0.8;
        mouseY = (e.clientY / window.innerHeight - 0.5) * 0.8;
    }

    function onWindowResize() {
        camera.aspect = window.innerWidth / window.innerHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(window.innerWidth, window.innerHeight);
    }

    function animate() {
        requestAnimationFrame(animate);

        const time = Date.now() * 0.0015;

        if (!isAccelerating) {
            // Smooth Floating Idle Animation
            mainGroup.position.y = Math.sin(time * 2) * 0.15;
            mainGroup.rotation.y += (mouseX - mainGroup.rotation.y) * 0.05;
            mainGroup.rotation.x += (mouseY - mainGroup.rotation.x) * 0.05;

            orbitalRing.rotation.z += 0.01;
            orbitalRing.rotation.y += 0.005;

            floatingSpheres.forEach(sphere => {
                sphere.position.y += sphere.userData.speedY;
                sphere.rotation.x += sphere.userData.rotSpeed;
                if (sphere.position.y > 6) sphere.position.y = -6;
            });
        } else {
            // Accelerated Warp Effect on Confirm
            mainGroup.rotation.y += 0.25;
            mainGroup.rotation.x += 0.15;
            mainGroup.scale.multiplyScalar(0.96);

            floatingSpheres.forEach(sphere => {
                sphere.position.z += 0.4;
            });
        }

        renderer.render(scene, camera);
    }

    // Initialize 3D Canvas
    init3D();

    // --- Interactive SweetAlert Logic ---
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            html: `
                <div class="badge-3d-avatar">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </div>
                <h2 class="cartoon-3d-title">Logging Out?</h2>
                <p class="cartoon-3d-text">Are you sure you want to end your current active session?</p>
            `,
            showCancelButton: true,
            confirmButtonText: '<i class="fa-solid fa-check"></i> Yes, Log Out',
            cancelButtonText: 'Cancel',
            customClass: {
                popup: 'cartoon-3d-popup',
                confirmButton: 'cartoon-confirm-btn',
                cancelButton: 'cartoon-cancel-btn'
            },
            buttonsStyling: false,
            reverseButtons: true,
            allowOutsideClick: false,
            allowEscapeKey: false
        }).then((result) => {
            if (result.isConfirmed) {
                // Trigger 3D Particle Acceleration
                isAccelerating = true;

                // Show Loading Spinner Modal
                Swal.fire({
                    html: `
                        <div class="badge-3d-avatar" style="background: linear-gradient(135deg, #ff4757, #ffa502);">
                            <i class="fa-solid fa-spinner fa-spin"></i>
                        </div>
                        <h2 class="cartoon-3d-title">Signing Out...</h2>
                        <p class="cartoon-3d-text">Securing your account details and clearing session.</p>
                    `,
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false,
                    customClass: {
                        popup: 'cartoon-3d-popup'
                    }
                });

                // Redirect after smooth visual transition
                setTimeout(() => {
                    window.location.href = 'logout.php?confirm=true';
                }, 1000);
            } else {
                // Return to referrer or dashboard
                if (document.referrer && !document.referrer.includes('logout.php')) {
                    window.location.href = document.referrer;
                } else {
                    window.location.href = 'dashboard.php';
                }
            }
        });
    });
</script>

</body>
</html>