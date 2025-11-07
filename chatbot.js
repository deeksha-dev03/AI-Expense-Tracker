const GEMINI_API_KEY = "YOUR_GEMINI_API_KEY"; // 🔑 Replace with your Gemini API key
let expenses = JSON.parse(localStorage.getItem("expenses")) || []; // Store expenses locally

async function sendMessage() {
    let userText = document.getElementById("userInput").value;
    if (userText.trim() === "") return;

    let chatbox = document.getElementById("chatbox");
    chatbox.innerHTML += `<p class="user-text">${userText}</p>`;
    document.getElementById("userInput").value = "";

    let response = await fetch("https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key=" + GEMINI_API_KEY, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            contents: [{ parts: [{ text: userText }] }]
        })
    });

    let data = await response.json();
    let botReply = data.candidates[0].content.parts[0].text;

    // 🔍 Check if user is adding an expense
    let expenseMatch = userText.match(/add expense (\d+) (?:to|on) (\w+) (?:via|by|using) (\w+)/i);
    if (expenseMatch) {
        let amount = parseFloat(expenseMatch[1]);
        let category = expenseMatch[2];
        let method = expenseMatch[3];
        let date = new Date().toISOString().split("T")[0]; // Current date

        expenses.push({ amount, category, method, date });
        localStorage.setItem("expenses", JSON.stringify(expenses));
        botReply = `✅ Expense added: ₹${amount} for ${category} via ${method} on ${date}.`;
    }

    // 📊 Category-wise expense summary
    if (userText.includes("category wise") || userText.includes("expenses by category")) {
        let categoryTotals = {};
        expenses.forEach(exp => {
            categoryTotals[exp.category] = (categoryTotals[exp.category] || 0) + exp.amount;
        });

        botReply = "<strong>📊 Expense Summary by Category</strong><br>";
        for (let category in categoryTotals) {
            botReply += `<strong>${category}</strong>: ₹${categoryTotals[category]}<br>`;
        }
    }

    // 📅 Today's expenses
    if (userText.includes("today's expense") || userText.includes("expense for today")) {
        let today = new Date().toISOString().split("T")[0];
        let todaysExpenses = expenses.filter(exp => exp.date === today);
        let total = todaysExpenses.reduce((sum, exp) => sum + exp.amount, 0);

        botReply = `<strong>📆 Today's Expenses</strong><br>Total: ₹${total}`;
    }

    // 💰 Financial summary (Income - Expenses)
    if (userText.includes("financial summary") || userText.includes("balance")) {
        let totalExpense = expenses.reduce((sum, exp) => sum + exp.amount, 0);
        let totalIncome = 50000; // 🎯 Static income (Can be fetched dynamically)

        let balance = totalIncome - totalExpense;
        botReply = `<strong>💰 Financial Summary</strong><br>Total Income: ₹${totalIncome}<br>Total Expense: ₹${totalExpense}<br>Balance: ₹${balance}`;
    }

    // 📆 Monthly expenses
    let monthMatch = userText.match(/expenses in (\w+)/i);
    if (monthMatch) {
        let monthName = monthMatch[1].toLowerCase();
        let months = { january: "01", february: "02", march: "03", april: "04", may: "05", june: "06",
                       july: "07", august: "08", september: "09", october: "10", november: "11", december: "12" };
        let monthNum = months[monthName];

        if (monthNum) {
            let totalExpense = expenses.filter(exp => exp.date.includes(`-${monthNum}-`)).reduce((sum, exp) => sum + exp.amount, 0);
            botReply = `📆 <strong>Expenses for ${monthName}</strong>: ₹${totalExpense}`;
        } else {
            botReply = "❌ Invalid month. Use full names (e.g., January, February).";
        }
    }

    // 📝 Display chatbot response
    chatbox.innerHTML += `<p class="bot-text">${botReply}</p>`;
}
