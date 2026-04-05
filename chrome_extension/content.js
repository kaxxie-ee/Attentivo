let popupVisible = false;
let currentSessionId = null;

chrome.runtime.onMessage.addListener((message) => {
  if (message.type === 'SESSION_ACTIVE') {
    currentSessionId = message.session_id;
    if (!popupVisible) {
      fetchAndShowQuestion(message.session_id, message.class_id);
    }
  }
});

// ✅ NEW: Fetch actual MCQ question from server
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
    } else {
      // If no questions available, show simple attention check
      showSimplePopup(sessionId);
    }
  } catch (err) {
    console.error('Failed to fetch question:', err);
    // Fallback to simple popup
    showSimplePopup(sessionId);
  }
}

// ✅ NEW: Display MCQ question popup
function showQuestionPopup(sessionId, question) {
  popupVisible = true;

  const popup = document.createElement('div');
  popup.id = 'atomic-popup';
  popup.style.cssText = `
    position: fixed;
    bottom: 20px;
    right: 20px;
    width: 400px;
    padding: 20px;
    background: #ffffff;
    border: 2px solid #0d6efd;
    border-radius: 12px;
    z-index: 999999;
    box-shadow: 0 8px 24px rgba(0,0,0,0.3);
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
  `;

  popup.innerHTML = `
    <div style="margin-bottom: 15px;">
      <strong style="color: #0d6efd; font-size: 16px;">📝 Quick Question</strong>
      <button id="closeBtn" style="float: right; background: none; border: none; font-size: 20px; cursor: pointer; color: #999;">×</button>
    </div>
    
    <p style="font-size: 15px; margin-bottom: 15px; color: #333;">
      ${question.question_text}
    </p>
    
    <div style="display: flex; flex-direction: column; gap: 8px;">
      <button class="option-btn" data-option="A" style="
        padding: 12px;
        background: #f8f9fa;
        border: 2px solid #dee2e6;
        border-radius: 6px;
        cursor: pointer;
        text-align: left;
        font-size: 14px;
        transition: all 0.2s;
      ">
        <strong>A.</strong> ${question.option_a}
      </button>
      
      <button class="option-btn" data-option="B" style="
        padding: 12px;
        background: #f8f9fa;
        border: 2px solid #dee2e6;
        border-radius: 6px;
        cursor: pointer;
        text-align: left;
        font-size: 14px;
        transition: all 0.2s;
      ">
        <strong>B.</strong> ${question.option_b}
      </button>
      
      <button class="option-btn" data-option="C" style="
        padding: 12px;
        background: #f8f9fa;
        border: 2px solid #dee2e6;
        border-radius: 6px;
        cursor: pointer;
        text-align: left;
        font-size: 14px;
        transition: all 0.2s;
      ">
        <strong>C.</strong> ${question.option_c}
      </button>
      
      <button class="option-btn" data-option="D" style="
        padding: 12px;
        background: #f8f9fa;
        border: 2px solid #dee2e6;
        border-radius: 6px;
        cursor: pointer;
        text-align: left;
        font-size: 14px;
        transition: all 0.2s;
      ">
        <strong>D.</strong> ${question.option_d}
      </button>
    </div>
    
    <p style="margin-top: 10px; font-size: 12px; color: #6c757d; text-align: center;">
      Answer to continue your session
    </p>
  `;

  document.body.appendChild(popup);

  // Add hover effects
  const optionButtons = popup.querySelectorAll('.option-btn');
  optionButtons.forEach(btn => {
    btn.addEventListener('mouseenter', () => {
      btn.style.background = '#e7f3ff';
      btn.style.borderColor = '#0d6efd';
    });
    btn.addEventListener('mouseleave', () => {
      btn.style.background = '#f8f9fa';
      btn.style.borderColor = '#dee2e6';
    });
    btn.addEventListener('click', () => {
      const selectedOption = btn.dataset.option;
      submitAnswer(sessionId, question.question_id, selectedOption, popup);
    });
  });

  // Close button
  document.getElementById('closeBtn').onclick = () => {
    popup.remove();
    popupVisible = false;
  };
}

// ✅ FALLBACK: Simple attention check (if no questions available)
function showSimplePopup(sessionId) {
  popupVisible = true;

  const popup = document.createElement('div');
  popup.style.cssText = `
    position: fixed;
    bottom: 20px;
    right: 20px;
    width: 300px;
    padding: 15px;
    background: #ffffff;
    border: 1px solid #ccc;
    border-radius: 8px;
    z-index: 999999;
    box-shadow: 0 4px 10px rgba(0,0,0,0.2);
  `;

  popup.innerHTML = `
    <strong>Attention Check</strong>
    <p>Are you focused on the class?</p>
    <button id="yesBtn" style="margin-right: 10px; padding: 8px 16px; cursor: pointer;">Yes</button>
    <button id="noBtn" style="padding: 8px 16px; cursor: pointer;">No</button>
  `;

  document.body.appendChild(popup);

  document.getElementById('yesBtn').onclick = () => {
    popup.remove();
    popupVisible = false;
  };
  
  document.getElementById('noBtn').onclick = () => {
    popup.remove();
    popupVisible = false;
  };
}

// ✅ FIXED: Submit answer with correct field names
function submitAnswer(sessionId, questionId, selectedOption, popup) {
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
      const feedback = document.createElement('div');
      feedback.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        background: ${data.is_correct ? '#d4edda' : '#f8d7da'};
        color: ${data.is_correct ? '#155724' : '#721c24'};
        border: 1px solid ${data.is_correct ? '#c3e6cb' : '#f5c6cb'};
        border-radius: 8px;
        z-index: 999999;
        font-weight: bold;
      `;
      feedback.textContent = data.is_correct ? '✅ Correct!' : '❌ Incorrect';
      document.body.appendChild(feedback);
      
      setTimeout(() => feedback.remove(), 3000);
    }
    popup.remove();
    popupVisible = false;
  })
  .catch(err => {
    console.error('Submit error:', err);
    popup.remove();
    popupVisible = false;
  });
}
