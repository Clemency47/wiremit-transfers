<?php declare(strict_types=1); ?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Wiremit Transfers</title>
  <style>
    body { font-family: system-ui, sans-serif; max-width: 960px; margin: 2rem auto; }
    table { border-collapse: collapse; width: 100%; }
    th, td { border: 1px solid #ccc; padding: .5rem; text-align: left; }
    form { margin-bottom: 2rem; padding: 1rem; border: 1px solid #ddd; }
    .err { color: #b00; } .ok { color: #080; }
    button.cancel { background-color: #ffcccc; border: 1px solid #cc0000; color: #cc0000; cursor: pointer; padding: 4px 8px; border-radius: 4px; }
    button.cancel:hover { background-color: #cc0000; color: white; }
  </style>
</head>
<body>
<h1>Wiremit Transfers</h1>

<form id="sendForm">
  <h2>Send money</h2>
  <label>Customer: <select id="customer"></select></label><br><br>
  <label>Recipient: <select id="recipient"></select></label><br><br>
  <label>Amount (USD 10–1000):
    <input id="amount" type="number" step="0.01" min="10" max="1000" required>
  </label><br><br>
  <button type="submit">Send</button>
  <p id="msg"></p>
</form>

<h2>Recent transfers</h2>
<table id="tx">
  <thead>
    <tr><th>ID</th><th>Customer</th><th>Recipient</th><th>Amount</th>
        <th>Fee</th><th>Total</th><th>Status</th><th>Created</th><th>Action</th></tr>
  </thead>
  <tbody></tbody>
</table>

<script>
const base = '/wiremit-transfers/public/api';
let customers = [];

async function loadCustomers() {
  try {
    const r = await fetch(`${base}/customers`);
    if (!r.ok) throw new Error('Failed to load customers');
    const json = await r.json();
    customers = json.data;
    
    const cs = document.getElementById('customer');
    cs.innerHTML = customers.map(c => `<option value="${c.id}">${c.full_name}</option>`).join('');
    cs.onchange = renderRecipients;
    renderRecipients();
  } catch (err) {
    console.error(err);
    document.getElementById('msg').textContent = 'Error connecting to API. Check console.';
    document.getElementById('msg').className = 'err';
  }
}

function renderRecipients() {
  const cid = +document.getElementById('customer').value;
  const c = customers.find(x => x.id === cid);
  if (!c) return;
  
  document.getElementById('recipient').innerHTML =
    c.recipients.map(r => `<option value="${r.id}">${r.full_name}</option>`).join('');
}

async function loadTransfers() {
  try {
    const r = await fetch(`${base}/transfers`);
    if (!r.ok) throw new Error('Failed to load transfers');
    const json = await r.json();
    const rows = json.data;
    
    document.querySelector('#tx tbody').innerHTML = rows.map(t => {
      // Only show Cancel button if status is PENDING
      const actionBtn = t.status === 'PENDING' 
        ? `<button class="cancel" onclick="cancelTransfer(${t.id})">Cancel</button>` 
        : '';
        
      return `
      <tr id="row-${t.id}">
        <td>${t.id}</td>
        <td>${t.customer_name}</td>
        <td>${t.recipient_name}</td>
        <td>${t.amount}</td>
        <td>${t.fee}</td>
        <td>${t.total}</td>
        <td id="status-${t.id}">${t.status}</td>
        <td>${t.created_at}</td>
        <td>${actionBtn}</td>
      </tr>`;
    }).join('');
  } catch (err) {
    console.error(err);
  }
}

// Function to handle the PATCH /cancel endpoint
async function cancelTransfer(id) {
  if (!confirm('Are you sure you want to cancel this transfer?')) return;
  
  try {
    const r = await fetch(`${base}/transfers/${id}/cancel`, {
      method: 'PATCH'
    });
    const j = await r.json();
    
    if (!r.ok) {
      alert(j.error || 'Failed to cancel');
      return;
    }
    
    // Update just the status in the table without reloading everything
    const statusTd = document.getElementById(`status-${id}`);
    statusTd.textContent = 'CANCELLED';
    
    // Remove the cancel button
    const row = document.getElementById(`row-${id}`);
    row.lastElementChild.innerHTML = '';
    
  } catch (err) {
    console.error(err);
    alert('Error cancelling transfer');
  }
}

document.getElementById('sendForm').onsubmit = async (e) => {
  e.preventDefault();
  const msg = document.getElementById('msg');
  msg.textContent = ''; 
  msg.className = '';
  
  // UPDATED to Task 3 requirements: customerId and recipientId
  const body = {
    customerId:  +document.getElementById('customer').value,
    recipientId: +document.getElementById('recipient').value,
    amount:      +document.getElementById('amount').value,
  };
  
  try {
    const r = await fetch(`${base}/transfers`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body),
    });
    const j = await r.json();
    
    if (!r.ok) { 
      msg.textContent = j.error || 'Bad Request'; 
      msg.className = 'err'; 
      return; 
    }
    
    msg.textContent = `Sent! Fee $${Number(j.fee).toFixed(2)}, total $${Number(j.total).toFixed(2)}`;
    msg.className = 'ok';
    loadTransfers();
  } catch (err) {
    msg.textContent = 'Error sending transfer.';
    msg.className = 'err';
  }
};

loadCustomers();
loadTransfers();
</script>
</body>
</html>