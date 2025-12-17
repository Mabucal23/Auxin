<style>
  /* --- TOGGLE BUTTON (Gear Theme) --- */
  .auxinbot-toggle {
    position: fixed;
    bottom: 20px;
    right: 20px;
    width: 60px;
    height: 60px;
    /* Blue/Slate Gradient for "Facilities/Admin" look */
    background: linear-gradient(135deg, #2c3e50, #4ca1af); 
    border-radius: 50%;
    box-shadow: 0 4px 15px rgba(44, 62, 80, 0.4);
    border: none;
    cursor: pointer;
    z-index: 10000;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 30px; /* Large Gear Icon */
    transition: transform 0.3s;
    color: white; /* Gear color */
  }
  .auxinbot-toggle:hover { 
      transform: rotate(90deg) scale(1.1); /* Rotates like a real gear on hover */
  }

  /* --- CHAT CONTAINER --- */
  .auxinbot-container {
    position: fixed;
    bottom: 90px;
    right: 20px;
    width: 320px;
    height: 450px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 5px 25px rgba(0,0,0,0.2);
    display: none;
    flex-direction: column;
    z-index: 9999;
    overflow: hidden;
    border: 2px solid #2c3e50; /* Dark Border */
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  }

  /* Mobile Responsive */
  @media (max-width: 480px) {
    .auxinbot-container {
      width: calc(100% - 40px);
      right: 20px;
      left: 20px;
      bottom: 90px;
      height: 60vh;
    }
  }

  /* --- HEADER --- */
  .ab-header {
    background: linear-gradient(135deg, #2c3e50, #34495e);
    padding: 15px;
    color: white;
    font-weight: bold;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 1rem;
    letter-spacing: 0.5px;
  }
  .ab-close {
    background: none;
    border: none;
    color: white;
    font-size: 1.5rem;
    cursor: pointer;
    line-height: 1;
  }

  /* --- HISTORY AREA --- */
  .ab-history {
    flex-grow: 1;
    padding: 15px;
    overflow-y: auto;
    background-color: #ecf0f1; /* Light Grey background */
    display: flex;
    flex-direction: column;
    gap: 10px;
  }
  .ab-msg {
    padding: 10px 14px;
    border-radius: 10px;
    font-size: 0.9rem;
    max-width: 85%;
    line-height: 1.4;
    word-wrap: break-word;
    box-shadow: 0 1px 2px rgba(0,0,0,0.1);
  }
  
  /* Bot Message (White/Grey) */
  .ab-bot {
    align-self: flex-start;
    background: #ffffff;
    color: #2c3e50;
    border-left: 4px solid #3498db; /* Blue accent line */
  }
  
  /* User Message (Blue) */
  .ab-user {
    align-self: flex-end;
    background: #3498db;
    color: white;
    border-bottom-right-radius: 2px;
  }

  /* --- INPUT AREA --- */
  .ab-controls {
    padding: 10px;
    border-top: 1px solid #bdc3c7;
    background: white;
    display: flex;
    gap: 8px;
  }
  .ab-input {
    flex-grow: 1;
    padding: 10px;
    border: 1px solid #bdc3c7;
    border-radius: 6px;
    outline: none;
    font-size: 0.95rem;
  }
  .ab-input:focus { border-color: #3498db; }
  
  .ab-send {
    background: #2c3e50;
    color: white;
    border: none;
    padding: 0 18px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 1.2rem;
    transition: background 0.2s;
  }
  .ab-send:hover { background: #34495e; }
</style>

<button class="auxinbot-toggle" onclick="toggleAuxinBot()">⚙️</button>

<div class="auxinbot-container" id="auxinbot-window">
    <div class="ab-header">
        <span>⚙️ AuxinBot Facilities</span>
        <button class="ab-close" onclick="toggleAuxinBot()">&times;</button>
    </div>
    
    <div class="ab-history" id="ab-history">
        <div class="ab-msg ab-bot">
            Hello! I am AuxinBot. I can help you with MinSU Facilities and Vehicle inquiries. How can I assist you?
        </div>
    </div>
    
    <div class="ab-controls">
        <input type="text" class="ab-input" id="ab-input" placeholder="Ask about facilities..." />
        <button class="ab-send" onclick="sendAuxinMessage()">➤</button>
    </div>
</div>

<script>
    function toggleAuxinBot() {
        const win = document.getElementById('auxinbot-window');
        win.style.display = (win.style.display === 'flex') ? 'none' : 'flex';
        
        // Auto-focus input on Desktop
        if (window.innerWidth > 500 && win.style.display === 'flex') {
             document.getElementById('ab-input').focus();
        }
    }

    async function sendAuxinMessage() {
        const inputEl = document.getElementById('ab-input');
        const historyEl = document.getElementById('ab-history');
        const userText = inputEl.value.trim();

        if (!userText) return;

        // 1. Show User Message
        historyEl.innerHTML += `<div class="ab-msg ab-user">${userText}</div>`;
        inputEl.value = '';
        historyEl.scrollTop = historyEl.scrollHeight; 

        // 2. Show Loading
        const loadingId = "loading-" + Date.now();
        historyEl.innerHTML += `<div class="ab-msg ab-bot" id="${loadingId}">Checking facilities database...</div>`;
        historyEl.scrollTop = historyEl.scrollHeight;

        try {
            const response = await fetch('chat_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ message: userText })
            });

            const data = await response.json();

            // 3. Remove Loading & Show Answer
            const loadBubble = document.getElementById(loadingId);
            if(loadBubble) loadBubble.remove();

            if (data.response) {
                let cleanResponse = data.response.replace(/\n/g, "<br>");
                // Bold formatting cleanup
                cleanResponse = cleanResponse.replace(/\*\*(.*?)\*\*/g, '<b>$1</b>');
                historyEl.innerHTML += `<div class="ab-msg ab-bot">${cleanResponse}</div>`;
            } else {
                historyEl.innerHTML += `<div class="ab-msg ab-bot" style="color:red">System Error: ${data.error}</div>`;
            }

        } catch (error) {
            console.error(error);
            const loadBubble = document.getElementById(loadingId);
            if(loadBubble) loadBubble.remove();
            historyEl.innerHTML += `<div class="ab-msg ab-bot" style="color:red">Server connection failed.</div>`;
        }
        historyEl.scrollTop = historyEl.scrollHeight;
    }

    document.getElementById('ab-input').addEventListener("keypress", function(event) {
        if (event.key === "Enter") sendAuxinMessage();
    });
</script>