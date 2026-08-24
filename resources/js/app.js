import { BrowserQRCodeReader } from '@zxing/browser';

const appShell = document.querySelector('.app-shell');
const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
const sidebarClose = document.querySelector('[data-sidebar-close]');
const sidebarScrim = document.querySelector('[data-sidebar-scrim]');

document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
	const input = document.getElementById(toggle.dataset.passwordToggle);

	if (!input) {
		return;
	}

	toggle.addEventListener('click', () => {
		const isPassword = input.type === 'password';
		input.type = isPassword ? 'text' : 'password';
		toggle.textContent = isPassword ? 'Hide' : 'Show';
		toggle.setAttribute('aria-label', `${isPassword ? 'Hide' : 'Show'} password`);
	});
});

function setSidebarOpen(isOpen) {
	appShell?.classList.toggle('sidebar-open', isOpen);
	sidebarToggle?.setAttribute('aria-expanded', String(isOpen));
}

sidebarToggle?.addEventListener('click', () => setSidebarOpen(true));
sidebarClose?.addEventListener('click', () => setSidebarOpen(false));
sidebarScrim?.addEventListener('click', () => setSidebarOpen(false));

const selectedCameraStorageKey = 'attendance.selectedCameraDeviceId';

const resultMessages = {
	success: 'Attendance recorded successfully.',
	already_recorded: 'Attendance was already recorded for this session.',
	invalid_qr: 'This QR code is invalid or was not recognized.',
	student_not_eligible: 'This student is not enrolled in this session subject.',
	student_inactive: 'This student account is inactive and cannot scan in.',
	session_not_active: 'This session is no longer active. Scanning has stopped.',
	unauthorized_session: 'You are not authorized to scan this session.',
	invalid_request: 'The scan request was invalid. Please try again.',
	rate_limited: 'Too many scans. Please wait before scanning again.',
};

let audioContext = null;

function ensureAudioContext() {
	if (!window.AudioContext && !window.webkitAudioContext) {
		return null;
	}

	if (!audioContext) {
		audioContext = new (window.AudioContext || window.webkitAudioContext)();
	}

	if (audioContext.state === 'suspended') {
		audioContext.resume();
	}

	return audioContext;
}

function playFeedbackTone({ frequency, duration, type, volume, delay = 0 }) {
	const context = ensureAudioContext();

	if (!context) {
		return;
	}

	const oscillator = context.createOscillator();
	const gainNode = context.createGain();
	const startTime = context.currentTime + delay;

	oscillator.type = type;
	oscillator.frequency.setValueAtTime(frequency, startTime);
	gainNode.gain.setValueAtTime(0.0001, startTime);
	gainNode.gain.exponentialRampToValueAtTime(volume, startTime + 0.01);
	gainNode.gain.exponentialRampToValueAtTime(0.0001, startTime + duration);

	oscillator.connect(gainNode);
	gainNode.connect(context.destination);
	oscillator.start(startTime);
	oscillator.stop(startTime + duration);
}

document.querySelectorAll('[data-attendance-scanner]').forEach((scannerElement) => {
	initializeAttendanceScanner(scannerElement);
});

function initializeAttendanceScanner(scannerElement) {
	const video = scannerElement.querySelector('[data-scanner-video]');
	const cameraSelect = scannerElement.querySelector('[data-scanner-camera]');
	const refreshButton = scannerElement.querySelector('[data-scanner-refresh]');
	const startButton = scannerElement.querySelector('[data-scanner-start]');
	const stopButton = scannerElement.querySelector('[data-scanner-stop]');
	const stateElement = scannerElement.querySelector('[data-scanner-state]');
	const feedbackElement = scannerElement.querySelector('[data-scanner-feedback]');
	const mobileBlock = scannerElement.querySelector('[data-scanner-mobile-block]');
	const desktopContent = scannerElement.querySelector('[data-scanner-desktop-content]');
	const endpoint = scannerElement.dataset.attendanceEndpoint;
	const isMobileOrTablet = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini|Tablet/i.test(navigator.userAgent)
		|| (navigator.maxTouchPoints > 1 && /Macintosh/i.test(navigator.userAgent));

	if (isMobileOrTablet) {
		desktopContent?.setAttribute('hidden', 'hidden');
		mobileBlock?.removeAttribute('hidden');
		return;
	}

	const reader = new BrowserQRCodeReader();
	let preferredDeviceId = window.localStorage.getItem(selectedCameraStorageKey);
	let currentStream = null;
	let decodeControls = null;
	let activeDeviceId = null;
	let scanInFlight = false;
	let cooldownTimer = null;
	let rateLimitedUntil = 0;
	let selectedDeviceWasExplicit = Boolean(preferredDeviceId);

	setState('Checking camera availability...');
	refreshCameras();
	refreshButton?.addEventListener('click', () => refreshCameras(true));

	cameraSelect.addEventListener('change', () => {
		selectedDeviceWasExplicit = true;
		const deviceId = cameraSelect.value;

		if (deviceId) {
			preferredDeviceId = deviceId;
			selectedDeviceWasExplicit = true;
			window.localStorage.setItem(selectedCameraStorageKey, deviceId);

			if (currentStream && deviceId !== activeDeviceId) {
				switchCamera();
			} else {
				startButton.disabled = false;
				setState('Camera selected. Start the scanner when ready.');
			}
		} else {
			selectedDeviceWasExplicit = false;
			startButton.disabled = true;
			setState('Choose a camera before starting.');
		}
	});

	startButton.addEventListener('click', startScanner);
	stopButton.addEventListener('click', () => stopScanner('Scanner stopped.'));

	if (navigator.mediaDevices?.addEventListener) {
		navigator.mediaDevices.addEventListener('devicechange', handleDeviceChange);
	}

	window.addEventListener('pagehide', () => {
		stopScanner();
		navigator.mediaDevices?.removeEventListener?.('devicechange', handleDeviceChange);
	});

	async function refreshCameras(isManualRefresh = false) {
		if (!navigator.mediaDevices?.getUserMedia || !navigator.mediaDevices?.enumerateDevices) {
			showError('This browser does not support camera access.');
			return;
		}

		try {
			const permissionStream = await navigator.mediaDevices.getUserMedia({
				video: true,
				audio: false,
			});
			permissionStream.getTracks().forEach((track) => track.stop());

			const devices = await navigator.mediaDevices.enumerateDevices();
			const cameras = devices.filter((device) => device.kind === 'videoinput');
			const selectedCameraId = cameraSelect.value || preferredDeviceId;
			const selectedCamera = cameras.find((camera) => camera.deviceId === selectedCameraId);

			cameraSelect.replaceChildren(new Option('Choose a camera', ''));
			cameras.forEach((camera, index) => {
				cameraSelect.add(new Option(camera.label || `Camera ${index + 1}`, camera.deviceId));
			});
			cameraSelect.disabled = cameras.length === 0;

			if (cameras.length === 0) {
				stopScanner();
				showError('No camera is available. Connect a camera and try again.');
				return;
			}

			const cameraToSelect = selectedCamera || cameras[0];
			cameraSelect.value = cameraToSelect.deviceId;
			selectedDeviceWasExplicit = Boolean(cameraSelect.value);
			preferredDeviceId = cameraToSelect.deviceId;
			window.localStorage.setItem(selectedCameraStorageKey, preferredDeviceId);
			startButton.disabled = false;
			if (isManualRefresh && selectedCameraId && !selectedCamera) {
				showError(`Previously selected camera unavailable. Switched to ${cameraToSelect.label || 'the first available camera'}.`);
				return;
			}
			setState(currentStream ? 'Scanner running.' : 'Camera ready. Start the scanner when ready.');
		} catch (error) {
			console.error(error);
			showError('Camera devices could not be listed. Check browser permissions and try again.');
		}
	}

	async function handleDeviceChange() {
		const selectedDeviceId = cameraSelect.value;
		await refreshCameras();

		if (currentStream && selectedDeviceId && cameraSelect.value !== selectedDeviceId) {
			stopScanner();
			showError('The selected camera is no longer available. Choose another camera.');
		}
	}

	async function startScanner() {
		const deviceId = cameraSelect.value;

		if (!deviceId) {
			showError('Choose a camera before starting the scanner.');
			return;
		}

		if (!navigator.mediaDevices?.getUserMedia) {
			showError('This browser does not support camera access.');
			return;
		}

		stopScanner();
		clearFeedback();
		setState('Requesting camera permission...');

		try {
			currentStream = await navigator.mediaDevices.getUserMedia({
				video: { deviceId: { exact: deviceId } },
				audio: false,
			});
			video.srcObject = currentStream;
			await video.play();
			decodeControls = await reader.decodeFromStream(currentStream, video, handleDecode);
			activeDeviceId = deviceId;
			startButton.disabled = true;
			stopButton.disabled = false;
			cameraSelect.disabled = false;
			setState('Scanner running.');
		} catch (error) {
			console.error(error);
			stopScanner();
			showError(cameraErrorMessage(error));
		}
	}

	function switchCamera() {
		setState('Switching camera...');
		stopScanner();
		startScanner();
	}

	function handleDecode(result, error) {
		if (!result || scanInFlight || cooldownTimer || Date.now() < rateLimitedUntil) {
			return;
		}

		submitScan(result.getText());
	}

	async function submitScan(qrPayload) {
		scanInFlight = true;
		setState('Processing scan...');

		try {
			const response = await fetch(endpoint, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'Accept': 'application/json',
					'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
				},
				body: JSON.stringify({ qr_payload: qrPayload }),
			});
			const body = await response.json().catch(() => ({}));
			handleServerResult(response, body);
		} catch (error) {
			console.error(error);
			showError('The attendance request failed. Check your connection and try again.');
		} finally {
			scanInFlight = false;
			cooldownTimer = window.setTimeout(() => {
				cooldownTimer = null;
				if (currentStream) {
					setState('Scanner running.');
				}
			}, 1200);
		}
	}

	function handleServerResult(response, body) {
		const status = body.status;
		const message = resultMessages[status] || (response.ok ? 'Scan processed.' : 'The scan could not be processed.');

		if (status === 'rate_limited') {
			rateLimitedUntil = Date.now() + 60000;
			stopScanner(message);
			startButton.disabled = true;
			showError(message);
			window.setTimeout(() => {
				if (Date.now() >= rateLimitedUntil && cameraSelect.value) {
					startButton.disabled = false;
					setState('Rate limit cooldown complete. Start the scanner when ready.');
				}
			}, 60000);
			return;
		}

		if (status === 'session_not_active' || status === 'unauthorized_session' || response.status === 401 || response.status === 403) {
			stopScanner(message);
			showError(message);
			return;
		}

		if (status === 'success' || status === 'already_recorded') {
			showSuccess(message);
			return;
		}

		showError(message);
	}

	function stopScanner(message = '') {
		decodeControls?.stop?.();
		decodeControls = null;
		currentStream?.getTracks().forEach((track) => track.stop());
		currentStream = null;
		activeDeviceId = null;
		video.srcObject = null;
		stopButton.disabled = true;
		cameraSelect.disabled = false;
		startButton.disabled = !cameraSelect.value;

		if (message) {
			setState(message);
		}
	}

	function cameraErrorMessage(error) {
		if (error?.name === 'NotAllowedError' || error?.name === 'SecurityError') {
			return 'Camera permission was denied. Allow camera access and try again.';
		}
		if (error?.name === 'NotFoundError' || error?.name === 'OverconstrainedError') {
			return selectedDeviceWasExplicit
				? 'The selected camera is unavailable. Choose another camera.'
				: 'No usable camera is available.';
		}
		if (error?.name === 'NotReadableError') {
			return 'The selected camera is already in use or cannot be read.';
		}

		return 'The selected camera could not be started. Try again explicitly.';
	}

	function setState(message) {
		stateElement.textContent = message;
	}

	function showSuccess(message) {
		feedbackElement.className = 'alert alert-success mt-3 mb-0';
		feedbackElement.textContent = message;
		playFeedbackTone({ frequency: 880, duration: 0.12, type: 'sine', volume: 0.06 });
		playFeedbackTone({ frequency: 1320, duration: 0.14, type: 'triangle', volume: 0.04, delay: 0.08 });
	}

	function showError(message) {
		feedbackElement.className = 'alert alert-danger mt-3 mb-0';
		feedbackElement.textContent = message;
		playFeedbackTone({ frequency: 220, duration: 0.12, type: 'square', volume: 0.05 });
		playFeedbackTone({ frequency: 160, duration: 0.18, type: 'sawtooth', volume: 0.04, delay: 0.09 });
	}

	function clearFeedback() {
		feedbackElement.className = 'alert d-none mt-3 mb-0';
		feedbackElement.textContent = '';
	}
}
