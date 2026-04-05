// ==========================================
// popup.js (ENHANCED VERSION)
// Shows session status and question schedule
// ==========================================

const ACTIVE_SESSION_URL = 'http://localhost/attention_tracker/api/sessions/active.php';

// Format milliseconds to MM:SS
function formatTime(ms) {
    const totalSeconds = Math.floor(ms / 1000);
    const minutes = Math.floor(totalSeconds / 60);
    const seconds = totalSeconds % 60;
    return `${minutes}:${seconds.toString().padStart(2, '0')}`;
}

// Check session status on popup open
async function checkSession() {
    const loading = document.getElementById('loading');
    const statusContainer = document.getElementById('status-container');
    const statusIndicator = document.getElementById('status-indicator');
    const statusText = document.getElementById('status-text');
    const sessionInfo = document.getElementById('session-info');
    const scheduleInfo = document.getElementById('schedule-info');

    try {
        const response = await fetch(ACTIVE_SESSION_URL, {
            credentials: 'include'
        });

        const data = await response.json();

        loading.style.display = 'none';
        statusContainer.style.display = 'block';

        if (data.active) {
            // Active session
            statusIndicator.classList.add('active');
            statusIndicator.classList.remove('inactive');
            statusText.textContent = 'Session Active';
            
            sessionInfo.style.display = 'block';
            document.getElementById('class-name').textContent = data.class_name || 'Unknown';
            document.getElementById('session-id').textContent = data.session_id || '-';

            // Get schedule from background script
            chrome.runtime.sendMessage({ type: 'GET_SCHEDULE' }, (response) => {
                if (response && response.schedule && response.schedule.length > 0) {
                    scheduleInfo.style.display = 'block';
                    displaySchedule(response.schedule);
                }
            });
        } else {
            // No active session
            statusIndicator.classList.add('inactive');
            statusIndicator.classList.remove('active');
            statusText.textContent = 'No Active Session';
            sessionInfo.style.display = 'none';
            scheduleInfo.style.display = 'none';
        }
    } catch (err) {
        loading.style.display = 'none';
        statusContainer.style.display = 'block';
        
        statusIndicator.classList.add('inactive');
        statusIndicator.classList.remove('active');
        statusText.textContent = 'Error - Check Login';
        sessionInfo.style.display = 'none';
        scheduleInfo.style.display = 'none';
        
        console.error('Failed to check session:', err);
    }
}

// Display question schedule
function displaySchedule(schedule) {
    const scheduleList = document.getElementById('schedule-list');
    scheduleList.innerHTML = '';

    const now = Date.now();
    
    schedule.forEach((item, index) => {
        const div = document.createElement('div');
        div.className = 'schedule-item';
        
        if (item.executed) {
            div.classList.add('executed');
        } else if (index === schedule.findIndex(q => !q.executed)) {
            div.classList.add('next');
        }

        const timeUntil = item.scheduledTime - now;
        const timeDisplay = item.executed 
            ? '✓ Done' 
            : timeUntil > 0 
                ? `in ${formatTime(timeUntil)}`
                : 'Due now';

        div.innerHTML = `
            <span>Q${item.questionNumber} (${item.window})</span>
            <span style="font-size: 11px;">${timeDisplay}</span>
        `;
        
        scheduleList.appendChild(div);
    });
}

// Refresh button handler
document.getElementById('refresh-btn').addEventListener('click', () => {
    document.getElementById('loading').style.display = 'block';
    document.getElementById('status-container').style.display = 'none';
    
    // Trigger background script to check now
    chrome.runtime.sendMessage({ type: 'CHECK_SESSION_NOW' });
    
    // Also check in popup
    setTimeout(checkSession, 1000);
});

// Check on popup open
checkSession();

// Auto-refresh every 5 seconds while popup is open
setInterval(checkSession, 5000);
