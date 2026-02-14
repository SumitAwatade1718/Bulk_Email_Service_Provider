<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="https://cdn-icons-png.flaticon.com/512/281/281769.png" type="image/x-icon">
<title>�� Innovative Email Scheduler Pro</title>
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
<style>
{
margin: 0;
padding: 0;
box-sizing: border-box;
}
body {
font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
min-height: 100vh;
color: #333;
}
.container {
max-width: 1400px;
margin: 0 auto;
padding: 20px;
}
/* Header with Glassmorphism /
.header {
background: rgba(255, 255, 255, 0.1);
backdrop-filter: blur(20px);
border-radius: 20px;
padding: 20px 30px;
margin-bottom: 30px;
border: 1px solid rgba(255, 255, 255, 0.2);
box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
}
.header h1 {
color: white;
text-align: center;
font-size: 2.5rem;
margin-bottom: 10px;
text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
}
.header p {
color: rgba(255, 255, 255, 0.9);
text-align: center;
font-size: 1.1rem;
}
/* Main Content Grid /
.main-grid {
display: grid;
grid-template-columns: 300px 1fr;
gap: 30px;
margin-bottom: 30px;
}
/* Sidebar /
.sidebar {
background: rgba(255, 255, 255, 0.95);
border-radius: 20px;
padding: 25px;
box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
height: fit-content;
}
.sidebar h3 {
color: #667eea;
margin-bottom: 20px;
font-size: 1.3rem;
border-bottom: 2px solid #667eea;
padding-bottom: 10px;
}
.quick-stats {
margin-bottom: 25px;
}
.stat-item {
display: flex;
justify-content: space-between;
align-items: center;
padding: 15px;
background: linear-gradient(135deg, #f8f9ff 0%, #e8f0ff 100%);
border-radius: 12px;
margin-bottom: 10px;
border-left: 4px solid #667eea;
}
.stat-value {
font-size: 1.5rem;
font-weight: bold;
color: #667eea;
}
.stat-label {
color: #666;
font-size: 0.9rem;
}
/* Main Form Area /
.form-container {
background: rgba(255, 255, 255, 0.95);
border-radius: 20px;
padding: 30px;
box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
}
.form-header {
text-align: center;
margin-bottom: 30px;
}
.form-header h2 {
color: #667eea;
font-size: 2rem;
margin-bottom: 10px;
}
.form-header p {
color: #666;
font-size: 1.1rem;
}
/* Enhanced Form Groups /
.form-group {
margin-bottom: 25px;
}
.form-group label {
display: block;
margin-bottom: 8px;
font-weight: 600;
color: #333;
font-size: 1rem;
}
.form-control {
width: 100%;
padding: 15px;
border: 2px solid #e1e5e9;
border-radius: 12px;
font-size: 1rem;
transition: all 0.3s ease;
background: #f8f9fa;
}
.form-control:focus {
outline: none;
border-color: #667eea;
background: white;
box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}
/* Email Input Methods /
.input-methods {
display: grid;
grid-template-columns: 1fr 1fr;
gap: 20px;
margin-bottom: 25px;
}
.input-method {
background: linear-gradient(135deg, #f8f9ff 0%, #e8f0ff 100%);
border: 2px solid #e1e5e9;
border-radius: 15px;
padding: 20px;
cursor: pointer;
transition: all 0.3s ease;
text-align: center;
}
.input-method:hover {
border-color: #667eea;
transform: translateY(-2px);
box-shadow: 0 5px 15px rgba(102, 126, 234, 0.2);
}
.input-method.active {
border-color: #667eea;
background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
color: white;
}
.input-method i {
font-size: 2rem;
margin-bottom: 10px;
display: block;
}
/* Scheduling Section /
.scheduling-section {
background: linear-gradient(135deg, #fff5f5 0%, #fff0f0 100%);
border-radius: 15px;
padding: 25px;
margin-bottom: 25px;
border: 2px solid #ffe0e0;
}
.schedule-options {
display: grid;
grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
gap: 15px;
margin-top: 20px;
}
.schedule-option {
background: white;
border: 2px solid #ffe0e0;
border-radius: 12px;
padding: 20px;
text-align: center;
cursor: pointer;
transition: all 0.3s ease;
}
.schedule-option:hover {
border-color: #ff6b6b;
transform: translateY(-2px);
}
.schedule-option.active {
border-color: #ff6b6b;
background: linear-gradient(135deg, #ff6b6b 0%, #ff8e8e 100%);
color: white;
}
/* Rich Text Editor /
.editor-container {
border: 2px solid #e1e5e9;
border-radius: 15px;
overflow: hidden;
margin-bottom: 25px;
}
.editor-toolbar {
background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
padding: 15px;
display: flex;
flex-wrap: wrap;
gap: 10px;
border-bottom: 1px solid #e1e5e9;
}
.toolbar-btn {
background: white;
border: 1px solid #e1e5e9;
border-radius: 8px;
padding: 10px 15px;
cursor: pointer;
transition: all 0.3s ease;
font-size: 0.9rem;
}
.toolbar-btn:hover {
background: #667eea;
color: white;
border-color: #667eea;
}
.editor-content {
min-height: 300px;
padding: 20px;
background: white;
outline: none;
font-size: 1rem;
line-height: 1.6;
}
/* Submit Button /
.submit-section {
text-align: center;
margin-top: 30px;
}
.submit-btn {
background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
color: white;
border: none;
padding: 18px 40px;
border-radius: 50px;
font-size: 1.2rem;
font-weight: 600;
cursor: pointer;
transition: all 0.3s ease;
box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
}
.submit-btn:hover {
transform: translateY(-2px);
box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
}
.submit-btn:active {
transform: translateY(0);
}
/* Progress Bar /
.progress-container {
display: none;
margin-top: 20px;
}
.progress-bar {
width: 100%;
height: 8px;
background: #e1e5e9;
border-radius: 4px;
overflow: hidden;
}
.progress-fill {
height: 100%;
background: linear-gradient(90deg, #667eea, #764ba2);
width: 0%;
transition: width 0.3s ease;
}
/* Success/Error Messages /
.message {
padding: 15px;
border-radius: 10px;
margin: 20px 0;
display: none;
}
.message.success {
background: #d4edda;
color: #155724;
border: 1px solid #c3e6cb;
}
.message.error {
background: #f8d7da;
color: #721c24;
border: 1px solid #f5c6cb;
}
/* Responsive Design /
@media (max-width: 768px) {
.main-grid {
grid-template-columns: 1fr;
}
.input-methods {
grid-template-columns: 1fr;
}
.schedule-options {
grid-template-columns: 1fr;
}
}
/* Animations /
@keyframes fadeInUp {
from {
opacity: 0;
transform: translateY(30px);
}
to {
opacity: 1;
transform: translateY(0);
}
}
.fade-in-up {
animation: fadeInUp 0.6s ease-out;
}
/* Custom Scrollbar /
::-webkit-scrollbar {
width: 8px;
}
::-webkit-scrollbar-track {
background: #f1f1f1;
border-radius: 4px;
}
::-webkit-scrollbar-thumb {
background: #667eea;
border-radius: 4px;
}
::-webkit-scrollbar-thumb:hover {
background: #5a6fd8;
}
</style>
</head>
<body>
<div class="container">
<!-- Header -->
<div class="header fade-in-up">
<h1>�� Innovative Email Scheduler Pro</h1>
<p>Advanced email scheduling with AI-powered insights and smart automation</p>
</div>
<!-- Main Grid -->
<div class="main-grid">
<!-- Sidebar -->
<div class="sidebar fade-in-up">
<h3>📊 Quick Stats</h3>
<div class="quick-stats">
<div class="stat-item">
<div>
<div class="stat-value" id="totalEmails">0</div>
<div class="stat-label">Total Emails</div>
</div>
<i class="fas fa-envelope" style="color: #667eea;"></i>
</div>
<div class="stat-item">
<div>
<div class="stat-value" id="scheduledEmails">0</div>
<div class="stat-label">Scheduled</div>
</div>
<i class="fas fa-clock" style="color: #667eea;"></i>
</div>
<div class="stat-item">
<div>
<div class="stat-value" id="sentEmails">0</div>
<div class="stat-label">Sent Today</div>
</div>
<i class="fas fa-check-circle" style="color: #667eea;"></i>
</div>
</div>
<h3>⚡ Quick Actions</h3>
<div style="display: flex; flex-direction: column; gap: 10px;">
<button class="toolbar-btn" onclick="loadTemplate('welcome')">
<i class="fas fa-star"></i> Welcome Template
</button>
<button class="toolbar-btn" onclick="loadTemplate('newsletter')">
<i class="fas fa-newspaper"></i> Newsletter
</button>
<button class="toolbar-btn" onclick="loadTemplate('promotion')">
<i class="fas fa-tag"></i> Promotion
</button>
<button class="toolbar-btn" onclick="showAnalytics()">
<i class="fas fa-chart-line"></i> Analytics
</button>
</div>
</div>
<!-- Main Form -->
<div class="form-container fade-in-up">
<div class="form-header">
<h2>✉️ Compose & Schedule</h2>
<p>Create engaging emails and schedule them for optimal delivery times</p>
</div>
<form id="emailForm" action="schedule_email.php" method="POST" enctype="multipart/form-data">
<input type="hidden" name="send_option" id="send_option" value="now">
<input type="hidden" name="emailMethod" id="emailMethod" value="manual">
<!-- From Email -->
<div class="form-group">
<label for="fromEmail">�� From Email:</label>
<input type="email" class="form-control" id="fromEmail" name="fromEmail" readonly>
<small style="color: #28a745; margin-top: 5px; display: block;">
<i class="fas fa-check-circle"></i> Verified Email Account
</small>
</div>
<!-- Email Input Methods -->
<div class="form-group">
<label>�� Recipients:</label>
<div class="input-methods">
<div class="input-method active" onclick="selectInputMethod('manual')">
<i class="fas fa-keyboard"></i>
<div>Manual Input</div>
<small>Type email addresses</small>
</div>
<div class="input-method" onclick="selectInputMethod('csv')">
<i class="fas fa-file-csv"></i>
<div>CSV Upload</div>
<small>Bulk import</small>
</div>
</div>
</div>
<!-- Manual Input Section -->
<div id="manualInputSection" class="form-group">
<label for="emails">�� Email Addresses:</label>
<textarea class="form-control" id="emails" name="emails" rows="4"
placeholder="Enter email addresses separated by commas&#10;Example: john@example.com, jane@example.com"></textarea>
<small style="color: #666; margin-top: 5px;">
<i class="fas fa-info-circle"></i> Separate multiple emails with commas
</small>
</div>
<!-- CSV Upload Section -->
<div id="csvInputSection" class="form-group" style="display: none;">
<label for="csv_file">�� Upload CSV File:</label>
<input type="file" class="form-control" id="csv_file" name="csv_file" accept=".csv">
<small style="color: #666; margin-top: 5px;">
<i class="fas fa-download"></i>
<a href="DEMOUPLOAD.csv" download style="color: #667eea;">Download Sample CSV</a>
</small>
</div>
<!-- Subject -->
<div class="form-group">
<label for="subject">📝 Subject Line:</label>
<input type="text" class="form-control" id="subject" name="subject"
placeholder="Enter an engaging subject line..." required>
<div style="margin-top: 5px; font-size: 0.9rem; color: #666;">
<span id="subjectLength">0</span>/60 characters
</div>
</div>
<!-- Email Body -->
<div class="form-group">
<label for="body">📄 Email Content:</label>
<div class="editor-container">
<div class="editor-toolbar">
<button type="button" class="toolbar-btn" onclick="formatText('bold')" title="Bold">
<i class="fas fa-bold"></i>
</button>
<button type="button" class="toolbar-btn" onclick="formatText('italic')" title="Italic">
<i class="fas fa-italic"></i>
</button>
<button type="button" class="toolbar-btn" onclick="formatText('underline')" title="Underline">
<i class="fas fa-underline"></i>
</button>
<button type="button" class="toolbar-btn" onclick="formatText('insertUnorderedList')" title="Bullet List">
<i class="fas fa-list-ul"></i>
</button>
<button type="button" class="toolbar-btn" onclick="formatText('insertOrderedList')" title="Numbered List">
<i class="fas fa-list-ol"></i>
</button>
<button type="button" class="toolbar-btn" onclick="formatText('justifyLeft')" title="Align Left">
<i class="fas fa-align-left"></i>
</button>
<button type="button" class="toolbar-btn" onclick="formatText('justifyCenter')" title="Align Center">
<i class="fas fa-align-center"></i>
</button>
<button type="button" class="toolbar-btn" onclick="formatText('justifyRight')" title="Align Right">
<i class="fas fa-align-right"></i>
</button>
<button type="button" class="toolbar-btn" id="speechBtn" onclick="toggleSpeechRecognition()" title="Speech to Text">
<i class="fas fa-microphone"></i>
</button>
</div>
<div class="editor-content" id="richTextEditor" contenteditable="true"
placeholder="Start typing your email content here..."></div>
<textarea class="form-control" id="body" name="body" style="display: none;" required></textarea>
</div>
</div>
<!-- Scheduling Section -->
<div class="scheduling-section">
<h3 style="color: #ff6b6b; margin-bottom: 15px;">
<i class="fas fa-clock"></i> Smart Scheduling
</h3>
<div class="schedule-options">
<div class="schedule-option active" onclick="selectScheduleOption('now')">
<i class="fas fa-paper-plane"></i>
<div>Send Now</div>
<small>Immediate delivery</small>
</div>
<div class="schedule-option" onclick="selectScheduleOption('later')">
<i class="fas fa-calendar-alt"></i>
<div>Schedule Later</div>
<small>Choose date & time</small>
</div>
<div class="schedule-option" onclick="selectScheduleOption('optimal')">
<i class="fas fa-brain"></i>
<div>Optimal Time</div>
<small>AI recommended</small>
</div>
<div class="schedule-option" onclick="selectScheduleOption('recurring')">
<i class="fas fa-redo"></i>
<div>Recurring</div>
<small>Set patterns</small>
</div>
</div>
<!-- Schedule Options -->
<div id="scheduleOptions" style="display: none; margin-top: 20px;">
<div class="form-group">
<label for="scheduled_time">📅 Schedule Date & Time:</label>
<input type="datetime-local" class="form-control" id="scheduled_time" name="scheduled_time">
<small style="color: #666; margin-top: 5px;">
<i class="fas fa-lightbulb"></i> Best times: 9 AM, 2 PM, or 7 PM for higher engagement
</small>
</div>
</div>
</div>
<!-- Attachment -->
<div class="form-group">
<label for="attachment">�� Attachment:</label>
<input type="file" class="form-control" id="attachment" name="attachment">
<small style="color: #666; margin-top: 5px;">
<i class="fas fa-info-circle"></i> Maximum file size: 10MB
</small>
</div>
<!-- Submit Section -->
<div class="submit-section">
<button type="submit" class="submit-btn" id="submitButton">
<i class="fas fa-paper-plane"></i> Send Emails
</button>
<!-- Progress Bar -->
<div class="progress-container" id="progressContainer">
<div class="progress-bar">
<div class="progress-fill" id="progressFill"></div>
</div>
<div style="margin-top: 10px; color: #666;">
<span id="progressText">Processing...</span>
</div>
</div>
</div>
</form>
<!-- Messages -->
<div class="message success" id="successMessage"></div>
<div class="message error" id="errorMessage"></div>
</div>
</div>
</div>
<script>
// Initialize the page
document.addEventListener('DOMContentLoaded', function() {
// Set user email from localStorage
const userEmail = localStorage.getItem('loggedInUserEmail');
if (userEmail) {
document.getElementById('fromEmail').value = userEmail;
} else {
window.location.href = 'index1.html';
}
// Initialize subject length counter
document.getElementById('subject').addEventListener('input', function() {
const length = this.value.length;
document.getElementById('subjectLength').textContent = length;
if (length > 50) {
document.getElementById('subjectLength').style.color = '#ff6b6b';
} else {
document.getElementById('subjectLength').style.color = '#666';
}
});
// Initialize rich text editor
const editor = document.getElementById('richTextEditor');
editor.addEventListener('input', updateHiddenTextarea);
});
// Input Method Selection
function selectInputMethod(method) {
// Update active state
document.querySelectorAll('.input-method').forEach(btn => btn.classList.remove('active'));
event.currentTarget.classList.add('active');
// Show/hide sections
if (method === 'manual') {
document.getElementById('manualInputSection').style.display = 'block';
document.getElementById('csvInputSection').style.display = 'none';
} else {
document.getElementById('manualInputSection').style.display = 'none';
document.getElementById('csvInputSection').style.display = 'block';
}
 // Set hidden field for backend
 document.getElementById('emailMethod').value = method;
}
// Schedule Option Selection
function selectScheduleOption(option) {
// Update active state
document.querySelectorAll('.schedule-option').forEach(btn => btn.classList.remove('active'));
event.currentTarget.classList.add('active');
// Show/hide schedule options
if (option === 'later' || option === 'optimal' || option === 'recurring') {
document.getElementById('scheduleOptions').style.display = 'block';
document.getElementById('submitButton').innerHTML = '<i class="fas fa-clock"></i> Schedule Emails';
    document.getElementById('send_option').value = 'schedule';
} else {
document.getElementById('scheduleOptions').style.display = 'none';
document.getElementById('submitButton').innerHTML = '<i class="fas fa-paper-plane"></i> Send Emails';
    document.getElementById('send_option').value = 'now';
}
// Set optimal time if selected
if (option === 'optimal') {
const optimalTime = getOptimalTime();
document.getElementById('scheduled_time').value = optimalTime;
}
}
// Get optimal sending time (AI recommendation)
function getOptimalTime() {
const now = new Date();
const tomorrow = new Date(now);
tomorrow.setDate(tomorrow.getDate() + 1);
tomorrow.setHours(9, 0, 0, 0); // 9 AM tomorrow
// Format for datetime-local input
const year = tomorrow.getFullYear();
const month = String(tomorrow.getMonth() + 1).padStart(2, '0');
const day = String(tomorrow.getDate()).padStart(2, '0');
const hours = String(tomorrow.getHours()).padStart(2, '0');
const minutes = String(tomorrow.getMinutes()).padStart(2, '0');
return ${year}-${month}-${day}T${hours}:${minutes};
}
// Load email templates
function loadTemplate(type) {
const editor = document.getElementById('richTextEditor');
const subject = document.getElementById('subject');
switch(type) {
case 'welcome':
subject.value = 'Welcome to Our Community! 🎉';
editor.innerHTML = <h2 style="color: #667eea;">Welcome aboard!</h2> <p>We're thrilled to have you join our community. Here's what you can expect:</p> <ul> <li>🎯 Exclusive content and insights</li> <li>🚀 Early access to new features</li> <li>💡 Tips and best practices</li> <li>🎁 Special member-only offers</li> </ul> <p>If you have any questions, feel free to reach out!</p> <p>Best regards,<br>The Team</p> ;
break;
case 'newsletter':
subject.value = 'This Week\'s Top Stories 📰';
editor.innerHTML = <h2 style="color: #667eea;">Weekly Newsletter</h2> <p>Here's what's happening this week:</p> <h3>�� Trending Topics</h3> <p>Stay updated with the latest industry trends and insights.</p> <h3>💡 Pro Tips</h3> <p>Expert advice to help you succeed in your journey.</p> <p>Stay tuned for more updates next week!</p> ;
break;
case 'promotion':
subject.value = 'Special Offer Just for You! 🎁';
editor.innerHTML = <h2 style="color: #ff6b6b;">Limited Time Offer!</h2> <p>Don't miss out on this exclusive deal:</p> <div style="background: #fff5f5; padding: 20px; border-radius: 10px; border-left: 4px solid #ff6b6b;"> <h3>�� 50% OFF Everything!</h3> <p>Use code: <strong>SAVE50</strong></p> <p>Valid until this weekend only!</p> </div> <p>Click here to claim your offer!</p> ;
break;
}
updateHiddenTextarea();
subject.dispatchEvent(new Event('input'));
}
// Show analytics (placeholder)
function showAnalytics() {
alert('📊 Analytics Dashboard\n\nComing soon! This will show detailed email performance metrics, open rates, click-through rates, and engagement analytics.');
}
// Speech recognition
let recognition = null;
let isListening = false;
function toggleSpeechRecognition() {
const btn = document.getElementById('speechBtn');
if (!recognition) {
const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
if (!SpeechRecognition) {
alert('Speech recognition is not supported in your browser. Try Chrome or Edge.');
return;
}
recognition = new SpeechRecognition();
recognition.continuous = true;
recognition.interimResults = true;
recognition.lang = 'en-US';
recognition.onresult = function(event) {
const transcript = Array.from(event.results)
.map(result => result[0].transcript)
.join('');
document.getElementById('richTextEditor').innerHTML += transcript;
updateHiddenTextarea();
};
recognition.onerror = function(event) {
console.error('Speech recognition error:', event.error);
isListening = false;
btn.innerHTML = '<i class="fas fa-microphone"></i>';
btn.style.background = '#667eea';
};
recognition.onend = function() {
isListening = false;
btn.innerHTML = '<i class="fas fa-microphone"></i>';
btn.style.background = '#667eea';
};
}
if (isListening) {
recognition.stop();
isListening = false;
btn.innerHTML = '<i class="fas fa-microphone"></i>';
btn.style.background = '#667eea';
} else {
recognition.start();
isListening = true;
btn.innerHTML = '<i class="fas fa-stop"></i>';
btn.style.background = '#ff6b6b';
}
}
// Rich text formatting
function formatText(command, value = null) {
document.execCommand(command, false, value);
updateHiddenTextarea();
}
// Update hidden textarea
function updateHiddenTextarea() {
document.getElementById('body').value = document.getElementById('richTextEditor').innerHTML;
}
// Form submission
document.getElementById('emailForm').addEventListener('submit', function(e) {
e.preventDefault();
// Update hidden textarea
updateHiddenTextarea();
// Validate form
if (!validateForm()) {
return;
}
// Show progress
showProgress();
// Submit form
const formData = new FormData(this);
fetch('schedule_email.php', {
method: 'POST',
body: formData
})
.then(response => response.json())
.then(data => {
hideProgress();
if (data.status === 'success') {
showMessage('success', '✅ ' + (data.message || 'Operation completed successfully!'));
resetForm();
} else {
showMessage('error', '❌ ' + (data.message || 'An error occurred'));
}
})
.catch(error => {
hideProgress();
showMessage('error', '❌ Network error: ' + error.message);
});
});
// Form validation
function validateForm() {
const emails = document.getElementById('emails').value;
const subject = document.getElementById('subject').value;
const body = document.getElementById('body').value;
if (!emails.trim()) {
showMessage('error', '❌ Please enter email addresses');
return false;
}
if (!subject.trim()) {
showMessage('error', '❌ Please enter a subject');
return false;
}
if (!body.trim()) {
showMessage('error', '❌ Please enter email content');
return false;
}
return true;
}
// Show/hide progress
function showProgress() {
document.getElementById('progressContainer').style.display = 'block';
document.getElementById('submitButton').disabled = true;
// Simulate progress
let progress = 0;
const interval = setInterval(() => {
progress += Math.random() * 15;
if (progress > 100) progress = 100;
document.getElementById('progressFill').style.width = progress + '%';
document.getElementById('progressText').textContent =
progress < 100 ? 'Processing...' : 'Completed!';
if (progress >= 100) {
clearInterval(interval);
}
}, 200);
}
function hideProgress() {
document.getElementById('progressContainer').style.display = 'none';
document.getElementById('submitButton').disabled = false;
document.getElementById('progressFill').style.width = '0%';
}
// Show messages
function showMessage(type, text) {
const messageElement = document.getElementById(type + 'Message');
messageElement.textContent = text;
messageElement.style.display = 'block';
setTimeout(() => {
messageElement.style.display = 'none';
}, 5000);
}
// Reset form
function resetForm() {
document.getElementById('emailForm').reset();
document.getElementById('richTextEditor').innerHTML = '';
document.getElementById('body').value = '';
document.getElementById('subjectLength').textContent = '0';
updateHiddenTextarea();
}
// Update stats (placeholder - would connect to real data)
function updateStats() {
// This would fetch real data from your backend
document.getElementById('totalEmails').textContent = Math.floor(Math.random() * 1000) + 500;
document.getElementById('scheduledEmails').textContent = Math.floor(Math.random() * 50) + 10;
document.getElementById('sentEmails').textContent = Math.floor(Math.random() * 100) + 25;
}
// Update stats every 30 seconds
setInterval(updateStats, 30000);
updateStats(); // Initial update
</script>
</body>
</html>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="https://cdn-icons-png.flaticon.com/512/281/281769.png" type="image/x-icon">
<title>�� Innovative Email Scheduler Pro</title>
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
<style>
{
margin: 0;
padding: 0;
box-sizing: border-box;
}
body {
font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
min-height: 100vh;
color: #333;
}
.container {
max-width: 1400px;
margin: 0 auto;
padding: 20px;
}
/* Header with Glassmorphism /
.header {
background: rgba(255, 255, 255, 0.1);
backdrop-filter: blur(20px);
border-radius: 20px;
padding: 20px 30px;
margin-bottom: 30px;
border: 1px solid rgba(255, 255, 255, 0.2);
box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
}
.header h1 {
color: white;
text-align: center;
font-size: 2.5rem;
margin-bottom: 10px;
text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
}
.header p {
color: rgba(255, 255, 255, 0.9);
text-align: center;
font-size: 1.1rem;
}
/* Main Content Grid /
.main-grid {
display: grid;
grid-template-columns: 300px 1fr;
gap: 30px;
margin-bottom: 30px;
}
/* Sidebar /
.sidebar {
background: rgba(255, 255, 255, 0.95);
border-radius: 20px;
padding: 25px;
box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
height: fit-content;
}
.sidebar h3 {
color: #667eea;
margin-bottom: 20px;
font-size: 1.3rem;
border-bottom: 2px solid #667eea;
padding-bottom: 10px;
}
.quick-stats {
margin-bottom: 25px;
}
.stat-item {
display: flex;
justify-content: space-between;
align-items: center;
padding: 15px;
background: linear-gradient(135deg, #f8f9ff 0%, #e8f0ff 100%);
border-radius: 12px;
margin-bottom: 10px;
border-left: 4px solid #667eea;
}
.stat-value {
font-size: 1.5rem;
font-weight: bold;
color: #667eea;
}
.stat-label {
color: #666;
font-size: 0.9rem;
}
/* Main Form Area /
.form-container {
background: rgba(255, 255, 255, 0.95);
border-radius: 20px;
padding: 30px;
box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
}
.form-header {
text-align: center;
margin-bottom: 30px;
}
.form-header h2 {
color: #667eea;
font-size: 2rem;
margin-bottom: 10px;
}
.form-header p {
color: #666;
font-size: 1.1rem;
}
/* Enhanced Form Groups /
.form-group {
margin-bottom: 25px;
}
.form-group label {
display: block;
margin-bottom: 8px;
font-weight: 600;
color: #333;
font-size: 1rem;
}
.form-control {
width: 100%;
padding: 15px;
border: 2px solid #e1e5e9;
border-radius: 12px;
font-size: 1rem;
transition: all 0.3s ease;
background: #f8f9fa;
}
.form-control:focus {
outline: none;
border-color: #667eea;
background: white;
box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}
/* Email Input Methods /
.input-methods {
display: grid;
grid-template-columns: 1fr 1fr;
gap: 20px;
margin-bottom: 25px;
}
.input-method {
background: linear-gradient(135deg, #f8f9ff 0%, #e8f0ff 100%);
border: 2px solid #e1e5e9;
border-radius: 15px;
padding: 20px;
cursor: pointer;
transition: all 0.3s ease;
text-align: center;
}
.input-method:hover {
border-color: #667eea;
transform: translateY(-2px);
box-shadow: 0 5px 15px rgba(102, 126, 234, 0.2);
}
.input-method.active {
border-color: #667eea;
background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
color: white;
}
.input-method i {
font-size: 2rem;
margin-bottom: 10px;
display: block;
}
/* Scheduling Section /
.scheduling-section {
background: linear-gradient(135deg, #fff5f5 0%, #fff0f0 100%);
border-radius: 15px;
padding: 25px;
margin-bottom: 25px;
border: 2px solid #ffe0e0;
}
.schedule-options {
display: grid;
grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
gap: 15px;
margin-top: 20px;
}
.schedule-option {
background: white;
border: 2px solid #ffe0e0;
border-radius: 12px;
padding: 20px;
text-align: center;
cursor: pointer;
transition: all 0.3s ease;
}
.schedule-option:hover {
border-color: #ff6b6b;
transform: translateY(-2px);
}
.schedule-option.active {
border-color: #ff6b6b;
background: linear-gradient(135deg, #ff6b6b 0%, #ff8e8e 100%);
color: white;
}
/* Rich Text Editor /
.editor-container {
border: 2px solid #e1e5e9;
border-radius: 15px;
overflow: hidden;
margin-bottom: 25px;
}
.editor-toolbar {
background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
padding: 15px;
display: flex;
flex-wrap: wrap;
gap: 10px;
border-bottom: 1px solid #e1e5e9;
}
.toolbar-btn {
background: white;
border: 1px solid #e1e5e9;
border-radius: 8px;
padding: 10px 15px;
cursor: pointer;
transition: all 0.3s ease;
font-size: 0.9rem;
}
.toolbar-btn:hover {
background: #667eea;
color: white;
border-color: #667eea;
}
.editor-content {
min-height: 300px;
padding: 20px;
background: white;
outline: none;
font-size: 1rem;
line-height: 1.6;
}
/* Submit Button /
.submit-section {
text-align: center;
margin-top: 30px;
}
.submit-btn {
background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
color: white;
border: none;
padding: 18px 40px;
border-radius: 50px;
font-size: 1.2rem;
font-weight: 600;
cursor: pointer;
transition: all 0.3s ease;
box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
}
.submit-btn:hover {
transform: translateY(-2px);
box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
}
.submit-btn:active {
transform: translateY(0);
}
/* Progress Bar /
.progress-container {
display: none;
margin-top: 20px;
}
.progress-bar {
width: 100%;
height: 8px;
background: #e1e5e9;
border-radius: 4px;
overflow: hidden;
}
.progress-fill {
height: 100%;
background: linear-gradient(90deg, #667eea, #764ba2);
width: 0%;
transition: width 0.3s ease;
}
/* Success/Error Messages /
.message {
padding: 15px;
border-radius: 10px;
margin: 20px 0;
display: none;
}
.message.success {
background: #d4edda;
color: #155724;
border: 1px solid #c3e6cb;
}
.message.error {
background: #f8d7da;
color: #721c24;
border: 1px solid #f5c6cb;
}
/* Responsive Design /
@media (max-width: 768px) {
.main-grid {
grid-template-columns: 1fr;
}
.input-methods {
grid-template-columns: 1fr;
}
.schedule-options {
grid-template-columns: 1fr;
}
}
/* Animations /
@keyframes fadeInUp {
from {
opacity: 0;
transform: translateY(30px);
}
to {
opacity: 1;
transform: translateY(0);
}
}
.fade-in-up {
animation: fadeInUp 0.6s ease-out;
}
/* Custom Scrollbar /
::-webkit-scrollbar {
width: 8px;
}
::-webkit-scrollbar-track {
background: #f1f1f1;
border-radius: 4px;
}
::-webkit-scrollbar-thumb {
background: #667eea;
border-radius: 4px;
}
::-webkit-scrollbar-thumb:hover {
background: #5a6fd8;
}
</style>
</head>
<body>
<div class="container">
<!-- Header -->
<div class="header fade-in-up">
<h1>�� Innovative Email Scheduler Pro</h1>
<p>Advanced email scheduling with AI-powered insights and smart automation</p>
</div>
<!-- Main Grid -->
<div class="main-grid">
<!-- Sidebar -->
<div class="sidebar fade-in-up">
<h3>📊 Quick Stats</h3>
<div class="quick-stats">
<div class="stat-item">
<div>
<div class="stat-value" id="totalEmails">0</div>
<div class="stat-label">Total Emails</div>
</div>
<i class="fas fa-envelope" style="color: #667eea;"></i>
</div>
<div class="stat-item">
<div>
<div class="stat-value" id="scheduledEmails">0</div>
<div class="stat-label">Scheduled</div>
</div>
<i class="fas fa-clock" style="color: #667eea;"></i>
</div>
<div class="stat-item">
<div>
<div class="stat-value" id="sentEmails">0</div>
<div class="stat-label">Sent Today</div>
</div>
<i class="fas fa-check-circle" style="color: #667eea;"></i>
</div>
</div>
<h3>⚡ Quick Actions</h3>
<div style="display: flex; flex-direction: column; gap: 10px;">
<button class="toolbar-btn" onclick="loadTemplate('welcome')">
<i class="fas fa-star"></i> Welcome Template
</button>
<button class="toolbar-btn" onclick="loadTemplate('newsletter')">
<i class="fas fa-newspaper"></i> Newsletter
</button>
<button class="toolbar-btn" onclick="loadTemplate('promotion')">
<i class="fas fa-tag"></i> Promotion
</button>
<button class="toolbar-btn" onclick="showAnalytics()">
<i class="fas fa-chart-line"></i> Analytics
</button>
</div>
</div>
<!-- Main Form -->
<div class="form-container fade-in-up">
<div class="form-header">
<h2>✉️ Compose & Schedule</h2>
<p>Create engaging emails and schedule them for optimal delivery times</p>
</div>
<form id="emailForm" action="schedule_email.php" method="POST" enctype="multipart/form-data">
<!-- From Email -->
<div class="form-group">
<label for="fromEmail">�� From Email:</label>
<input type="email" class="form-control" id="fromEmail" name="fromEmail" readonly>
<small style="color: #28a745; margin-top: 5px; display: block;">
<i class="fas fa-check-circle"></i> Verified Email Account
</small>
</div>
<!-- Email Input Methods -->
<div class="form-group">
<label>�� Recipients:</label>
<div class="input-methods">
<div class="input-method active" onclick="selectInputMethod('manual')">
<i class="fas fa-keyboard"></i>
<div>Manual Input</div>
<small>Type email addresses</small>
</div>
<div class="input-method" onclick="selectInputMethod('csv')">
<i class="fas fa-file-csv"></i>
<div>CSV Upload</div>
<small>Bulk import</small>
</div>
</div>
</div>
<!-- Manual Input Section -->
<div id="manualInputSection" class="form-group">
<label for="emails">�� Email Addresses:</label>
<textarea class="form-control" id="emails" name="emails" rows="4"
placeholder="Enter email addresses separated by commas&#10;Example: john@example.com, jane@example.com"></textarea>
<small style="color: #666; margin-top: 5px;">
<i class="fas fa-info-circle"></i> Separate multiple emails with commas
</small>
</div>
<!-- CSV Upload Section -->
<div id="csvInputSection" class="form-group" style="display: none;">
<label for="csv_file">�� Upload CSV File:</label>
<input type="file" class="form-control" id="csv_file" name="csv_file" accept=".csv">
<small style="color: #666; margin-top: 5px;">
<i class="fas fa-download"></i>
<a href="DEMOUPLOAD.csv" download style="color: #667eea;">Download Sample CSV</a>
</small>
</div>
<!-- Subject -->
<div class="form-group">
<label for="subject">📝 Subject Line:</label>
<input type="text" class="form-control" id="subject" name="subject"
placeholder="Enter an engaging subject line..." required>
<div style="margin-top: 5px; font-size: 0.9rem; color: #666;">
<span id="subjectLength">0</span>/60 characters
</div>
</div>
<!-- Email Body -->
<div class="form-group">
<label for="body">📄 Email Content:</label>
<div class="editor-container">
<div class="editor-toolbar">
<button type="button" class="toolbar-btn" onclick="formatText('bold')" title="Bold">
<i class="fas fa-bold"></i>
</button>
<button type="button" class="toolbar-btn" onclick="formatText('italic')" title="Italic">
<i class="fas fa-italic"></i>
</button>
<button type="button" class="toolbar-btn" onclick="formatText('underline')" title="Underline">
<i class="fas fa-underline"></i>
</button>
<button type="button" class="toolbar-btn" onclick="formatText('insertUnorderedList')" title="Bullet List">
<i class="fas fa-list-ul"></i>
</button>
<button type="button" class="toolbar-btn" onclick="formatText('insertOrderedList')" title="Numbered List">
<i class="fas fa-list-ol"></i>
</button>
<button type="button" class="toolbar-btn" onclick="formatText('justifyLeft')" title="Align Left">
<i class="fas fa-align-left"></i>
</button>
<button type="button" class="toolbar-btn" onclick="formatText('justifyCenter')" title="Align Center">
<i class="fas fa-align-center"></i>
</button>
<button type="button" class="toolbar-btn" onclick="formatText('justifyRight')" title="Align Right">
<i class="fas fa-align-right"></i>
</button>
<button type="button" class="toolbar-btn" id="speechBtn" onclick="toggleSpeechRecognition()" title="Speech to Text">
<i class="fas fa-microphone"></i>
</button>
</div>
<div class="editor-content" id="richTextEditor" contenteditable="true"
placeholder="Start typing your email content here..."></div>
<textarea class="form-control" id="body" name="body" style="display: none;" required></textarea>
</div>
</div>
<!-- Scheduling Section -->
<div class="scheduling-section">
<h3 style="color: #ff6b6b; margin-bottom: 15px;">
<i class="fas fa-clock"></i> Smart Scheduling
</h3>
<div class="schedule-options">
<div class="schedule-option active" onclick="selectScheduleOption('now')">
<i class="fas fa-paper-plane"></i>
<div>Send Now</div>
<small>Immediate delivery</small>
</div>
<div class="schedule-option" onclick="selectScheduleOption('later')">
<i class="fas fa-calendar-alt"></i>
<div>Schedule Later</div>
<small>Choose date & time</small>
</div>
<div class="schedule-option" onclick="selectScheduleOption('optimal')">
<i class="fas fa-brain"></i>
<div>Optimal Time</div>
<small>AI recommended</small>
</div>
<div class="schedule-option" onclick="selectScheduleOption('recurring')">
<i class="fas fa-redo"></i>
<div>Recurring</div>
<small>Set patterns</small>
</div>
</div>
<!-- Schedule Options -->
<div id="scheduleOptions" style="display: none; margin-top: 20px;">
<div class="form-group">
<label for="scheduled_time">📅 Schedule Date & Time:</label>
<input type="datetime-local" class="form-control" id="scheduled_time" name="scheduled_time">
<small style="color: #666; margin-top: 5px;">
<i class="fas fa-lightbulb"></i> Best times: 9 AM, 2 PM, or 7 PM for higher engagement
</small>
</div>
</div>
</div>
<!-- Attachment -->
<div class="form-group">
<label for="attachment">�� Attachment:</label>
<input type="file" class="form-control" id="attachment" name="attachment">
<small style="color: #666; margin-top: 5px;">
<i class="fas fa-info-circle"></i> Maximum file size: 10MB
</small>
</div>
<!-- Submit Section -->
<div class="submit-section">
<button type="submit" class="submit-btn" id="submitButton">
<i class="fas fa-paper-plane"></i> Send Emails
</button>
<!-- Progress Bar -->
<div class="progress-container" id="progressContainer">
<div class="progress-bar">
<div class="progress-fill" id="progressFill"></div>
</div>
<div style="margin-top: 10px; color: #666;">
<span id="progressText">Processing...</span>
</div>
</div>
</div>
</form>
<!-- Messages -->
<div class="message success" id="successMessage"></div>
<div class="message error" id="errorMessage"></div>
</div>
</div>
</div>
<script>
// Initialize the page
document.addEventListener('DOMContentLoaded', function() {
// Set user email from localStorage
const userEmail = localStorage.getItem('loggedInUserEmail');
if (userEmail) {
document.getElementById('fromEmail').value = userEmail;
} else {
window.location.href = 'index1.html';
}
// Initialize subject length counter
document.getElementById('subject').addEventListener('input', function() {
const length = this.value.length;
document.getElementById('subjectLength').textContent = length;
if (length > 50) {
document.getElementById('subjectLength').style.color = '#ff6b6b';
} else {
document.getElementById('subjectLength').style.color = '#666';
}
});
// Initialize rich text editor
const editor = document.getElementById('richTextEditor');
editor.addEventListener('input', updateHiddenTextarea);
});
// Input Method Selection
function selectInputMethod(method) {
// Update active state
document.querySelectorAll('.input-method').forEach(btn => btn.classList.remove('active'));
event.currentTarget.classList.add('active');
// Show/hide sections
if (method === 'manual') {
document.getElementById('manualInputSection').style.display = 'block';
document.getElementById('csvInputSection').style.display = 'none';
} else {
document.getElementById('manualInputSection').style.display = 'none';
document.getElementById('csvInputSection').style.display = 'block';
}
}
// Schedule Option Selection
function selectScheduleOption(option) {
// Update active state
document.querySelectorAll('.schedule-option').forEach(btn => btn.classList.remove('active'));
event.currentTarget.classList.add('active');
// Show/hide schedule options
if (option === 'later' || option === 'optimal' || option === 'recurring') {
document.getElementById('scheduleOptions').style.display = 'block';
document.getElementById('submitButton').innerHTML = '<i class="fas fa-clock"></i> Schedule Emails';
} else {
document.getElementById('scheduleOptions').style.display = 'none';
document.getElementById('submitButton').innerHTML = '<i class="fas fa-paper-plane"></i> Send Emails';
}
// Set optimal time if selected
if (option === 'optimal') {
const optimalTime = getOptimalTime();
document.getElementById('scheduled_time').value = optimalTime;
}
}
// Get optimal sending time (AI recommendation)
function getOptimalTime() {
const now = new Date();
const tomorrow = new Date(now);
tomorrow.setDate(tomorrow.getDate() + 1);
tomorrow.setHours(9, 0, 0, 0); // 9 AM tomorrow
// Format for datetime-local input
const year = tomorrow.getFullYear();
const month = String(tomorrow.getMonth() + 1).padStart(2, '0');
const day = String(tomorrow.getDate()).padStart(2, '0');
const hours = String(tomorrow.getHours()).padStart(2, '0');
const minutes = String(tomorrow.getMinutes()).padStart(2, '0');
return ${year}-${month}-${day}T${hours}:${minutes};
}
// Load email templates
function loadTemplate(type) {
const editor = document.getElementById('richTextEditor');
const subject = document.getElementById('subject');
switch(type) {
case 'welcome':
subject.value = 'Welcome to Our Community! 🎉';
editor.innerHTML = <h2 style="color: #667eea;">Welcome aboard!</h2> <p>We're thrilled to have you join our community. Here's what you can expect:</p> <ul> <li>🎯 Exclusive content and insights</li> <li>🚀 Early access to new features</li> <li>💡 Tips and best practices</li> <li>🎁 Special member-only offers</li> </ul> <p>If you have any questions, feel free to reach out!</p> <p>Best regards,<br>The Team</p> ;
break;
case 'newsletter':
subject.value = 'This Week\'s Top Stories 📰';
editor.innerHTML = <h2 style="color: #667eea;">Weekly Newsletter</h2> <p>Here's what's happening this week:</p> <h3>�� Trending Topics</h3> <p>Stay updated with the latest industry trends and insights.</p> <h3>💡 Pro Tips</h3> <p>Expert advice to help you succeed in your journey.</p> <p>Stay tuned for more updates next week!</p> ;
break;
case 'promotion':
subject.value = 'Special Offer Just for You! 🎁';
editor.innerHTML = <h2 style="color: #ff6b6b;">Limited Time Offer!</h2> <p>Don't miss out on this exclusive deal:</p> <div style="background: #fff5f5; padding: 20px; border-radius: 10px; border-left: 4px solid #ff6b6b;"> <h3>�� 50% OFF Everything!</h3> <p>Use code: <strong>SAVE50</strong></p> <p>Valid until this weekend only!</p> </div> <p>Click here to claim your offer!</p> ;
break;
}
updateHiddenTextarea();
subject.dispatchEvent(new Event('input'));
}
// Show analytics (placeholder)
function showAnalytics() {
alert('📊 Analytics Dashboard\n\nComing soon! This will show detailed email performance metrics, open rates, click-through rates, and engagement analytics.');
}
// Speech recognition
let recognition = null;
let isListening = false;
function toggleSpeechRecognition() {
const btn = document.getElementById('speechBtn');
if (!recognition) {
const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
if (!SpeechRecognition) {
alert('Speech recognition is not supported in your browser. Try Chrome or Edge.');
return;
}
recognition = new SpeechRecognition();
recognition.continuous = true;
recognition.interimResults = true;
recognition.lang = 'en-US';
recognition.onresult = function(event) {
const transcript = Array.from(event.results)
.map(result => result[0].transcript)
.join('');
document.getElementById('richTextEditor').innerHTML += transcript;
updateHiddenTextarea();
};
recognition.onerror = function(event) {
console.error('Speech recognition error:', event.error);
isListening = false;
btn.innerHTML = '<i class="fas fa-microphone"></i>';
btn.style.background = '#667eea';
};
recognition.onend = function() {
isListening = false;
btn.innerHTML = '<i class="fas fa-microphone"></i>';
btn.style.background = '#667eea';
};
}
if (isListening) {
recognition.stop();
isListening = false;
btn.innerHTML = '<i class="fas fa-microphone"></i>';
btn.style.background = '#667eea';
} else {
recognition.start();
isListening = true;
btn.innerHTML = '<i class="fas fa-stop"></i>';
btn.style.background = '#ff6b6b';
}
}
// Rich text formatting
function formatText(command, value = null) {
document.execCommand(command, false, value);
updateHiddenTextarea();
}
// Update hidden textarea
function updateHiddenTextarea() {
document.getElementById('body').value = document.getElementById('richTextEditor').innerHTML;
}
// Form submission
document.getElementById('emailForm').addEventListener('submit', function(e) {
e.preventDefault();
// Update hidden textarea
updateHiddenTextarea();
// Validate form
if (!validateForm()) {
return;
}
// Show progress
showProgress();
// Submit form
const formData = new FormData(this);
fetch('schedule_email.php', {
method: 'POST',
body: formData
})
.then(response => response.json())
.then(data => {
hideProgress();
if (data.status === 'success') {
showMessage('success', '✅ ' + (data.message || 'Operation completed successfully!'));
resetForm();
} else {
showMessage('error', '❌ ' + (data.message || 'An error occurred'));
}
})
.catch(error => {
hideProgress();
showMessage('error', '❌ Network error: ' + error.message);
});
});
// Form validation
function validateForm() {
const emails = document.getElementById('emails').value;
const subject = document.getElementById('subject').value;
const body = document.getElementById('body').value;
if (!emails.trim()) {
showMessage('error', '❌ Please enter email addresses');
return false;
}
if (!subject.trim()) {
showMessage('error', '❌ Please enter a subject');
return false;
}
if (!body.trim()) {
showMessage('error', '❌ Please enter email content');
return false;
}
return true;
}
// Show/hide progress
function showProgress() {
document.getElementById('progressContainer').style.display = 'block';
document.getElementById('submitButton').disabled = true;
// Simulate progress
let progress = 0;
const interval = setInterval(() => {
progress += Math.random() * 15;
if (progress > 100) progress = 100;
document.getElementById('progressFill').style.width = progress + '%';
document.getElementById('progressText').textContent =
progress < 100 ? 'Processing...' : 'Completed!';
if (progress >= 100) {
clearInterval(interval);
}
}, 200);
}
function hideProgress() {
document.getElementById('progressContainer').style.display = 'none';
document.getElementById('submitButton').disabled = false;
document.getElementById('progressFill').style.width = '0%';
}
// Show messages
function showMessage(type, text) {
const messageElement = document.getElementById(type + 'Message');
messageElement.textContent = text;
messageElement.style.display = 'block';
setTimeout(() => {
messageElement.style.display = 'none';
}, 5000);
}
// Reset form
function resetForm() {
document.getElementById('emailForm').reset();
document.getElementById('richTextEditor').innerHTML = '';
document.getElementById('body').value = '';
document.getElementById('subjectLength').textContent = '0';
updateHiddenTextarea();
}
// Update stats (placeholder - would connect to real data)
function updateStats() {
// This would fetch real data from your backend
document.getElementById('totalEmails').textContent = Math.floor(Math.random() * 1000) + 500;
document.getElementById('scheduledEmails').textContent = Math.floor(Math.random() * 50) + 10;
document.getElementById('sentEmails').textContent = Math.floor(Math.random() * 100) + 25;
}
// Update stats every 30 seconds
setInterval(updateStats, 30000);
updateStats(); // Initial update
</script>
</body>
</html>
</edit_file>