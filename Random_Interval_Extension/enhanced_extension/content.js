// ==========================================
// content.js (ENHANCED VERSION)
// Displays questions on random schedule
// ==========================================

let popupVisible = false;
let currentSessionId = null;
let currentClassId = null;
let sessionActive = false;
let lastQuestionTime = 0;

const MIN_QUESTION_INTERVAL = 8 * 60 * 1000; // 8 minutes minimum between questions

// Listen for messages from background script
chrome.runtime.onMessage.addListener((message) => {
    if (message.type === 'SESSION_ACTIVE') {
        currentSessionId = message.session_id;
        currentClassId = message.class_id;
        sessionActive = true;
        
        console.log('Session active:', message.class_name);
        
        // Check if enough time has passed since last question
        const now = Date.now();
        const timeSinceLastQuestion = now - lastQuestionTime;
        
        if (!popupVisible && timeSinceLastQuestion >= MIN_QUESTION_INTERVAL) {
            // Fetch and show question
            fetchAndShowQuestion(message.session_id, message.class_id);
        }
    } else if (message.type === 'SESSION_INACTIVE') {
        sessionActive = false;
        currentSessionId = null;
        currentClassId = null;
        console.log('Session inactive');
    }
});

// Fetch random unanswered question from API
async function fetchAndShowQuestion(sessionId, classId) {
    try {
        const response = await fetch(
            `http://localhost/attention_tracker/api/questions/get_random.php?session_id=${sessionId}&class_id=${classId}`,
            {
                credentials: 'include'
            }
        );

        const data = await response.json();

        if (data.success && data.question) {
            showQuestionPopup(sessionId, data.question);
            lastQuestionTime = Date.now();
        } else {
            console.log('No questions available or already answered all');
        }
    } catch (err) {
        console.error('Failed to fetch question:', err);
    }
}

// Display MCQ question popup
function showQuestionPopup(sessionId, question) {
    // Prevent duplicate popups
    if (popupVisible) {
        console.log('Popup already visible, skipping');
        return;
    }
    
    popupVisible = true;

    const popup = document.createElement('div');
    popup.id = 'atomic-popup';
    popup.style.cssText = `
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 500px;
        max-width: 90%;
        padding: 25px;
        background: white;
        border: 3px solid #667eea;
        border-radius: 16px;
        z-index: 999999;
        box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        animation: slideIn 0.3s ease-out;
    `;

    // Add animation keyframes
    if (!document.getElementById('atomic-styles')) {
        const style = document.createElement('style');
        style.id = 'atomic-styles';
        style.textContent = `
            @keyframes slideIn {
                from {
                    transform: translate(-50%, -60%);
                    opacity: 0;
                }
                to {
                    transform: translate(-50%, -50%);
                    opacity: 1;
                }
            }
            @keyframes pulse {
                0%, 100% { transform: scale(1); }
                50% { transform: scale(1.05); }
            }
        `;
        document.head.appendChild(style);
    }

    popup.innerHTML = `
        <div style="margin-bottom: 20px; text-align: center;">
            <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                        color: white; 
                        padding: 12px; 
                        border-radius: 8px; 
                        margin-bottom: 15px;">
                <strong style="font-size: 18px;">📝 Attention Check</strong>
            </div>
            <p style="font-size: 12px; color: #666; margin: 0;">
                Answer to continue your session
            </p>
        </div>
        
        <p style="font-size: 16px; margin-bottom: 20px; color: #333; font-weight: 500; line-height: 1.5;">
            ${escapeHtml(question.question_text)}
        </p>
        
        <div style="display: flex; flex-direction: column; gap: 10px;">
            <button class="option-btn" data-option="A" style="
                padding: 14px;
                background: #f8f9fa;
                border: 2px solid #dee2e6;
                border-radius: 8px;
                cursor: pointer;
                text-align: left;
                font-size: 15px;
                transition: all 0.2s;
                font-family: inherit;
            ">
                <strong style="color: #667eea;">A.</strong> ${escapeHtml(question.option_a)}
            </button>
            
            <button class="option-btn" data-option="B" style="
                padding: 14px;
                background: #f8f9fa;
                border: 2px solid #dee2e6;
                border-radius: 8px;
                cursor: pointer;
                text-align: left;
                font-size: 15px;
                transition: all 0.2s;
                font-family: inherit;
            ">
                <strong style="color: #667eea;">B.</strong> ${escapeHtml(question.option_b)}
            </button>
            
            <button class="option-btn" data-option="C" style="
                padding: 14px;
                background: #f8f9fa;
                border: 2px solid #dee2e6;
                border-radius: 8px;
                cursor: pointer;
                text-align: left;
                font-size: 15px;
                transition: all 0.2s;
                font-family: inherit;
            ">
                <strong style="color: #667eea;">C.</strong> ${escapeHtml(question.option_c)}
            </button>
            
            <button class="option-btn" data-option="D" style="
                padding: 14px;
                background: #f8f9fa;
                border: 2px solid #dee2e6;
                border-radius: 8px;
                cursor: pointer;
                text-align: left;
                font-size: 15px;
                transition: all 0.2s;
                font-family: inherit;
            ">
                <strong style="color: #667eea;">D.</strong> ${escapeHtml(question.option_d)}
            </button>
        </div>
        
        <p style="margin-top: 15px; font-size: 11px; color: #999; text-align: center;">
            ATOMIC - Attention Monitoring System
        </p>
    `;

    document.body.appendChild(popup);

    // Add hover effects
    const optionButtons = popup.querySelectorAll('.option-btn');
    optionButtons.forEach(btn => {
        btn.addEventListener('mouseenter', () => {
            btn.style.background = '#e7f3ff';
            btn.style.borderColor = '#667eea';
            btn.style.transform = 'translateX(5px)';
        });
        btn.addEventListener('mouseleave', () => {
            btn.style.background = '#f8f9fa';
            btn.style.borderColor = '#dee2e6';
            btn.style.transform = 'translateX(0)';
        });
        btn.addEventListener('click', () => {
            const selectedOption = btn.dataset.option;
            submitAnswer(sessionId, question.question_id, selectedOption, popup);
        });
    });
}

// Helper function to escape HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Submit answer to API
function submitAnswer(sessionId, questionId, selectedOption, popup) {
    // Disable all buttons to prevent double-click
    const buttons = popup.querySelectorAll('.option-btn');
    buttons.forEach(btn => {
        btn.disabled = true;
        btn.style.opacity = '0.6';
        btn.style.cursor = 'not-allowed';
    });

    fetch('http://localhost/attention_tracker/api/responses/submit.php', {
        method: 'POST',
        credentials: 'include',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            session_id: sessionId,
            question_id: questionId,
            selected_option: selectedOption
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show feedback
            showFeedback(data.is_correct, popup);
            
            // Remove popup after 2 seconds
            setTimeout(() => {
                popup.remove();
                popupVisible = false;
            }, 2000);
        } else {
            alert('Failed to submit answer: ' + (data.error || 'Unknown error'));
            popup.remove();
            popupVisible = false;
        }
    })
    .catch(err => {
        console.error('Submit error:', err);
        alert('Network error. Please check your connection.');
        popup.remove();
        popupVisible = false;
    });
}

// Show feedback (correct/incorrect)
function showFeedback(isCorrect, popup) {
    const feedback = document.createElement('div');
    feedback.style.cssText = `
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: ${isCorrect ? '#28a745' : '#dc3545'};
        color: white;
        padding: 30px 50px;
        border-radius: 12px;
        font-size: 24px;
        font-weight: bold;
        z-index: 10;
        animation: pulse 0.5s ease-in-out;
        box-shadow: 0 4px 20px rgba(0,0,0,0.3);
    `;
    feedback.textContent = isCorrect ? '✅ Correct!' : '❌ Incorrect';
    popup.appendChild(feedback);
}

console.log('ATOMIC Content Script Loaded');
