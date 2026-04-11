import * as THREE from 'three';
import { FBXLoader } from 'three/addons/loaders/FBXLoader.js';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

const scene = new THREE.Scene();
const camera = new THREE.PerspectiveCamera( 75, window.innerWidth / window.innerHeight, 0.1, 1000 );
camera.position.set(5, 4, 6); 

const renderer = new THREE.WebGLRenderer({ antialias: true });
renderer.setSize( window.innerWidth, window.innerHeight );
renderer.setClearColor(0x000000, 1);

const container = document.getElementById('illustration-3d-container');
if (container) {
    container.appendChild( renderer.domElement );
} else {
    document.body.appendChild( renderer.domElement );
}

const controls = new OrbitControls(camera, renderer.domElement);
controls.enableDamping = true;
controls.target.set(1.5, 0, 0.5);

const ambientLight = new THREE.AmbientLight(0xffffff, 0.7);
scene.add(ambientLight);

const directionalLight = new THREE.DirectionalLight(0xffffff, 1.2);
directionalLight.position.set(5, 10, 5);
scene.add(directionalLight);

const textureLoader = new THREE.TextureLoader();
const materialKayu = new THREE.MeshStandardMaterial({
    color: 0xc1a07e,
    roughness: 0.8
});

textureLoader.load('model/wood/wood.fbm/Color_A02.jpg', (tex) => {
    tex.wrapS = tex.wrapT = THREE.RepeatWrapping;
    materialKayu.map = tex;
    materialKayu.needsUpdate = true;
});
textureLoader.load('model/wood/wood.fbm/normal_map.png', (tex) => {
    tex.wrapS = tex.wrapT = THREE.RepeatWrapping;
    materialKayu.normalMap = tex;
    materialKayu.needsUpdate = true;
});

const fbxLoader = new FBXLoader();

fbxLoader.load(
    'model/wood/wood.fbx',
    (fbx) => {
        let baseGeo = null;
        
        fbx.traverse((child) => {
            if (child.isMesh && !baseGeo) {
                baseGeo = child.geometry.clone();
                baseGeo.center();
            }
        });

        if (baseGeo) {
            baseGeo.computeBoundingBox();
            const size = new THREE.Vector3();
            baseGeo.boundingBox.getSize(size);
            
            const rakitanKayu = new THREE.Group();

            const balokKanan = new THREE.Mesh(baseGeo, materialKayu);
            balokKanan.scale.set(2.0 / size.x, 0.2 / size.y, 0.5 / size.z);
            balokKanan.position.set(1.2, 0.1, 0.25); 
            rakitanKayu.add(balokKanan);

            const balokKiri = new THREE.Mesh(baseGeo, materialKayu);
            balokKiri.scale.set(3.0 / size.x, 0.2 / size.y, 0.5 / size.z);
            balokKiri.position.set(1.16  , 0.1, -0.25);
            rakitanKayu.add(balokKiri);

            const balokAtas = new THREE.Mesh(baseGeo, materialKayu);
            balokAtas.scale.set(2.0 / size.x, 0.2 / size.y, 0.4 / size.z);
            balokAtas.position.set(1.0, 0.3, 0.0); 
            rakitanKayu.add(balokAtas);

            scene.add(rakitanKayu);
        }
    }
);

window.addEventListener('resize', () => {
    camera.aspect = window.innerWidth / window.innerHeight;
    camera.updateProjectionMatrix();
    renderer.setSize(window.innerWidth, window.innerHeight);
});

renderer.setAnimationLoop( animate );

function animate() {
    controls.update();
    renderer.render( scene, camera );
}