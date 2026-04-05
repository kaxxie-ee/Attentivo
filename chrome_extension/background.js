const CHECK_INTERVAL = 30000; // 30 seconds
const ACTIVE_SESSION_URL =
  'http://localhost/attention_tracker/api/sessions/active.php';

async function checkActiveSession() {
  try {
    const response = await fetch(ACTIVE_SESSION_URL, {
      credentials: 'include'
    });

    const data = await response.json();

    if (data.active) {
      chrome.tabs.query({}, (tabs) => {
        tabs.forEach(tab => {
          chrome.tabs.sendMessage(tab.id, {
            type: 'SESSION_ACTIVE',
            session_id: data.session_id,
            class_id: data.class_id
          });
        });
      });
    }
  } catch (err) {
    console.error('Session check failed', err);
  }
}

// Run on extension start
checkActiveSession();

// Run periodically
setInterval(checkActiveSession, CHECK_INTERVAL);
