// Face Detection and Recognition Core Functionality
class FaceDetectionService {
    constructor() {
        this.modelsLoaded = false;
        this.videoElement = null;
        this.canvasElement = null;
    }

    // Load face-api.js models
    async loadModels() {
        if (this.modelsLoaded) return true;

        try {
            // Use CDN for model loading (more reliable than local files)
            const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api/model';
            
            // Load required models
            await Promise.all([
                faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
                faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
                faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
                faceapi.nets.ssdMobilenetv1.loadFromUri(MODEL_URL)
            ]);

            this.modelsLoaded = true;
            console.log('Face-api.js models loaded successfully from CDN');
            return true;
        } catch (error) {
            console.error('Model loading failed:', error);
            throw new Error('Failed to load face recognition models. Please check your internet connection and refresh the page.');
        }
    }

    // Start camera
    async startCamera(videoElement) {
        try {
            this.videoElement = videoElement;
            
            const stream = await navigator.mediaDevices.getUserMedia({
                video: {
                    width: { ideal: 1280 },
                    height: { ideal: 720 },
                    facingMode: 'user'
                },
                audio: false
            });

            videoElement.srcObject = stream;
            
            return new Promise((resolve) => {
                videoElement.onloadedmetadata = () => {
                    videoElement.play();
                    resolve(true);
                };
            });
        } catch (error) {
            console.error('Camera startup failed:', error);
            throw new Error('Unable to access camera, please check permissions');
        }
    }

    // Stop camera
    stopCamera() {
        if (this.videoElement && this.videoElement.srcObject) {
            const stream = this.videoElement.srcObject;
            const tracks = stream.getTracks();
            tracks.forEach(track => track.stop());
            this.videoElement.srcObject = null;
        }
    }

    // Detect face and get descriptor
    async detectFace(videoElement) {
        try {
            // Use SSD MobileNet for face detection (more accurate)
            const detection = await faceapi
                .detectSingleFace(videoElement, new faceapi.SsdMobilenetv1Options())
                .withFaceLandmarks()
                .withFaceDescriptor();

            if (!detection) {
                return null;
            }

            return {
                descriptor: Array.from(detection.descriptor),
                detection: detection.detection,
                landmarks: detection.landmarks
            };
        } catch (error) {
            console.error('Face detection failed:', error);
            return null;
        }
    }

    // Detect in real-time and draw on video
    async detectAndDraw(videoElement, canvasElement) {
        if (!this.modelsLoaded) {
            await this.loadModels();
        }

        this.canvasElement = canvasElement;
        const displaySize = {
            width: videoElement.videoWidth,
            height: videoElement.videoHeight
        };

        faceapi.matchDimensions(canvasElement, displaySize);

        const detection = await faceapi
            .detectSingleFace(videoElement, new faceapi.SsdMobilenetv1Options())
            .withFaceLandmarks();

        if (detection) {
            const resizedDetection = faceapi.resizeResults(detection, displaySize);
            const ctx = canvasElement.getContext('2d');
            ctx.clearRect(0, 0, canvasElement.width, canvasElement.height);
            
            // Draw face bounding box
            faceapi.draw.drawDetections(canvasElement, resizedDetection);
            // Draw face landmarks
            faceapi.draw.drawFaceLandmarks(canvasElement, resizedDetection);
            
            return true;
        }

        return false;
    }

    // Compare two face descriptors
    compareFaces(descriptor1, descriptor2) {
        if (!descriptor1 || !descriptor2) return 1;
        
        const desc1 = new Float32Array(descriptor1);
        const desc2 = new Float32Array(descriptor2);
        
        // Calculate Euclidean distance
        const distance = faceapi.euclideanDistance(desc1, desc2);
        return distance;
    }

    // Find best match from all users
    findBestMatch(currentDescriptor, users) {
        let bestMatch = null;
        let minDistance = 0.6; // Threshold: distance less than 0.6 is considered the same person

        users.forEach(user => {
            try {
                const userDescriptor = JSON.parse(user.descriptor);
                const distance = this.compareFaces(currentDescriptor, userDescriptor);
                
                if (distance < minDistance) {
                    minDistance = distance;
                    bestMatch = {
                        ...user,
                        distance: distance,
                        confidence: ((1 - distance) * 100).toFixed(2)
                    };
                }
            } catch (error) {
                console.error('Failed to parse user descriptor:', error);
            }
        });

        return bestMatch;
    }

    // Capture photo functionality
    capturePhoto(videoElement) {
        const canvas = document.createElement('canvas');
        canvas.width = videoElement.videoWidth;
        canvas.height = videoElement.videoHeight;
        
        const ctx = canvas.getContext('2d');
        ctx.drawImage(videoElement, 0, 0);
        
        return canvas.toDataURL('image/jpeg', 0.95);
    }

    // Convert base64 to Blob
    dataURLtoBlob(dataURL) {
        const arr = dataURL.split(',');
        const mime = arr[0].match(/:(.*?);/)[1];
        const bstr = atob(arr[1]);
        let n = bstr.length;
        const u8arr = new Uint8Array(n);
        
        while (n--) {
            u8arr[n] = bstr.charCodeAt(n);
        }
        
        return new Blob([u8arr], { type: mime });
    }
}

// Create global instance
const faceService = new FaceDetectionService();

