// ==========================================
// background.js (ENHANCED VERSION)
// Random interval question scheduling
// ==========================================

const CHECK_INTERVAL = 10000; // Check for active session every 10 seconds
const ACTIVE_SESSION_URL = 'http://localhost/attention_tracker/api/sessions/active.php';

let activeSession = null;
let questionSchedule = [];
let scheduledTimers = [];

// Question timing windows for 1-hour session (in minutes)
const QUESTION_WINDOWS = [
    { min: 8, max: 12, label: 'Early' },      // 8-12 minutes
    { min: 20, max: 28, label: 'Mid-Early' }, // 20-28 minutes
    { min: 35, max: 43, label: 'Mid-Late' },  // 35-43 minutes
    { min: 50, max: 58, label: 'Late' }       // 50-58 minutes
];

// Function to generate random time within window
function getRandomTime(minMinutes, maxMinutes) {
    const randomMinutes = Math.random() * (maxMinutes - minMinutes) + minMinutes;
    return Math.floor(randomMinutes * 60 * 1000); // Convert to milliseconds
}

// Function to create question schedule
function createQuestionSchedule(sessionStartTime) {
    const schedule = [];
    
    QUESTION_WINDOWS.forEach((window, index) => {
        const delay = getRandomTime(window.min, window.max);
        const scheduledTime = sessionStartTime + delay;
        
        schedule.push({
            questionNumber: index + 1,
            window: window.label,
            delay: delay,
            scheduledTime: scheduledTime,
            executed: false
        });
    });
    
    console.log('Question schedule created:', schedule);
    return schedule;
}

// Function to schedule question notifications
function scheduleQuestions(sessionStartTime) {
    // Clear any existing timers
    scheduledTimers.forEach(timer => clearTimeout(timer));
    scheduledTimers = [];
    
    // Create new schedule
    questionSchedule = createQuestionSchedule(sessionStartTime);
    
    // Schedule each question
    questionSchedule.forEach((item, index) => {
        const now = Date.now();
        const timeUntilQuestion = item.scheduledTime - now;
        
        if (timeUntilQuestion > 0) {
            console.log(`Scheduling Question ${item.questionNumber} in ${Math.floor(timeUntilQuestion / 60000)} minutes`);
            
            const timer = setTimeout(() => {
                if (activeSession) {
                    console.log(`Triggering Question ${item.questionNumber}`);
                    item.executed = true;
                    notifyAllTabs();
                }
            }, timeUntilQuestion);
            
            scheduledTimers.push(timer);
        }
    });
}

// Function to check for active session
async function checkActiveSession() {
    try {
        const response = await fetch(ACTIVE_SESSION_URL, {
            credentials: 'include'
        });

        const data = await response.json();

        if (data.active) {
            // Session is active
            if (!activeSession || activeSession.session_id !== data.session_id) {
                // New session detected
                console.log('New active session detected:', data);
                activeSession = {
                    session_id: data.session_id,
                    class_id: data.class_id,
                    class_name: data.class_name,
                    started_at: Date.now()
                };
                
                // Schedule questions for this session
                scheduleQuestions(activeSession.started_at);
            }
            
            // Notify tabs about active session
            notifyAllTabs();
            
        } else {
            // No active session
            if (activeSession) {
                console.log('Session ended');
                
                // Clear scheduled questions
                scheduledTimers.forEach(timer => clearTimeout(timer));
                scheduledTimers = [];
                questionSchedule = [];
                activeSession = null;
                
                // Notify tabs session is inactive
                notifyAllTabs();
            }
        }
    } catch (err) {
        console.error('Session check failed:', err);
    }
}

// Function to notify all tabs
function notifyAllTabs() {
    chrome.tabs.query({}, (tabs) => {
        tabs.forEach(tab => {
            if (activeSession) {
                chrome.tabs.sendMessage(tab.id, {
                    type: 'SESSION_ACTIVE',
                    session_id: activeSession.session_id,
                    class_id: activeSession.class_id,
                    class_name: activeSession.class_name,
                    session_started_at: activeSession.started_at
                }).catch(err => {
                    // Ignore errors for tabs without content script
                });
            } else {
                chrome.tabs.sendMessage(tab.id, {
                    type: 'SESSION_INACTIVE'
                }).catch(err => {
                    // Ignore errors
                });
            }
        });
    });
}

// Run on extension startup
checkActiveSession();

// Run periodically
setInterval(checkActiveSession, CHECK_INTERVAL);

// Listen for messages from popup
chrome.runtime.onMessage.addListener((message, sender, sendResponse) => {
    if (message.type === 'CHECK_SESSION_NOW') {
        checkActiveSession();
        sendResponse({ success: true });
    } else if (message.type === 'GET_SCHEDULE') {
        // Return current question schedule for debugging
        sendResponse({
            activeSession: activeSession,
            schedule: questionSchedule,
            nextQuestion: questionSchedule.find(q => !q.executed)
        });
    }
    return true;
});

// Log when service worker starts
console.log('ATOMIC Background Service Worker Started');
console.log('Question Windows:', QUESTION_WINDOWS);
