let trackingInterval = null;
let isDutyOn = false;

document.addEventListener('DOMContentLoaded', function() {
    const dutyBtn = document.getElementById('dutyBtn');
    if (dutyBtn) {
        isDutyOn = dutyBtn.classList.contains('duty-on');
        if (isDutyOn) {
            startTracking();
        }
    }
});

function toggleDuty() {
    if (isDutyOn) {
        stopDuty();
    } else {
        startDuty();
    }
}

function startDuty() {
    if (!navigator.geolocation) {
        alert('Geolocation is not supported by your browser.');
        return;
    }

    navigator.geolocation.getCurrentPosition(function(position) {
        sendDutyToggle('on', position.coords.latitude, position.coords.longitude);
        isDutyOn = true;
        updateDutyUI(true);
        startTracking();
    }, function(err) {
        alert('Please allow location access to start duty. Error: ' + err.message);
    }, { enableHighAccuracy: true });
}

function stopDuty() {
    navigator.geolocation.getCurrentPosition(function(position) {
        sendDutyToggle('off', position.coords.latitude, position.coords.longitude);
    }, function() {
        sendDutyToggle('off', '', '');
    });

    isDutyOn = false;
    updateDutyUI(false);
    stopTracking();
}

function startTracking() {
    sendLocation();
    trackingInterval = setInterval(sendLocation, 120000);
}

function stopTracking() {
    if (trackingInterval) {
        clearInterval(trackingInterval);
        trackingInterval = null;
    }
}

function sendLocation() {
    if (!navigator.geolocation) return;

    navigator.geolocation.getCurrentPosition(function(position) {
        fetch('/api/locations.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'update_location',
                latitude: position.coords.latitude,
                longitude: position.coords.longitude
            })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                console.log('Location updated successfully');
            }
        })
        .catch(err => console.error('Location update failed:', err));
    }, function(err) {
        console.error('Geolocation error:', err.message);
    }, { enableHighAccuracy: true, timeout: 10000 });
}

function sendDutyToggle(status, lat, lng) {
    fetch('/api/locations.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'toggle_duty',
            status: status,
            latitude: lat,
            longitude: lng
        })
    })
    .then(r => r.json())
    .then(data => {
        console.log('Duty status updated:', data);
    })
    .catch(err => console.error('Duty toggle failed:', err));
}

function updateDutyUI(isOn) {
    const btn = document.getElementById('dutyBtn');
    const icon = document.getElementById('dutyIcon');
    const text = document.getElementById('dutyText');
    const status = document.getElementById('locationStatus');

    if (isOn) {
        btn.classList.remove('duty-off');
        btn.classList.add('duty-on');
        icon.className = 'bi bi-stop-circle';
        text.textContent = 'Stop Duty';
        status.innerHTML = '<small class="text-success"><i class="bi bi-geo-alt-fill"></i> Location tracking active</small>';
    } else {
        btn.classList.remove('duty-on');
        btn.classList.add('duty-off');
        icon.className = 'bi bi-play-circle';
        text.textContent = 'Start Duty';
        status.innerHTML = '<small class="text-muted"><i class="bi bi-geo-alt"></i> Location tracking off</small>';
    }
}
