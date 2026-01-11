<?php
session_start();
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit;
}

$userRole = strtolower($_SESSION['user']['role']); // 'admin' or 'staff'
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>📋 Smart POS Menu</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<style>
:root{
    --primary:#0dcaf0;
    --bg:#f1f5f9;
    --card:#ffffff;
    --text:#1e293b;
    --shadow:0 12px 30px rgba(0,0,0,.12);
}
body.dark{
    --bg:#0f172a;
    --card:#020617;
    --text:#e5e7eb;
}
*{box-sizing:border-box}
body{margin:0;font-family:'Segoe UI',sans-serif;background:var(--bg);color:var(--text);}
.app{display:flex;height:100vh;}
.sidebar{
    width:270px;
    background:linear-gradient(180deg,#0dcaf0,#0b5ed7);
    padding:20px;
    display:flex;
    flex-direction:column;
    color:#fff;
}
.sidebar h2{text-align:center;margin-bottom:25px}
.menu-btn{
    border:none;
    background:rgba(255,255,255,.15);
    color:#fff;
    padding:14px;
    margin-bottom:12px;
    border-radius:14px;
    font-weight:600;
    cursor:pointer;
    transition:.3s;
    text-align:left;
}
.menu-btn:hover,.menu-btn.active{
    background:#fff;
    color:#0b5ed7;
    transform:translateX(6px);
}
.logout{
    margin-top:auto;
    background:#ef4444;
    border:none;
    padding:12px;
    border-radius:50px;
    color:#fff;
    cursor:pointer;
    font-weight:600;
}
.content{flex:1;padding:20px}
.frame-box{
    position:relative;
    width:100%;
    height:100%;
    background:var(--card);
    border-radius:20px;
    box-shadow:var(--shadow);
    overflow:hidden;
}
.loader{
    position:absolute;
    inset:0;
    background:rgba(0,0,0,.15);
    backdrop-filter:blur(4px);
    display:flex;
    align-items:center;
    justify-content:center;
    z-index:10;
    display:none;
}
.spinner{
    width:45px;
    height:45px;
    border:5px solid #cbd5f5;
    border-top:5px solid var(--primary);
    border-radius:50%;
    animation:spin 1s linear infinite;
}
@keyframes spin{to{transform:rotate(360deg)}}
iframe{width:100%;height:100%;border:none;}
.theme-toggle{
    position:fixed;
    top:15px;
    right:20px;
    background:var(--card);
    border:none;
    padding:10px 14px;
    border-radius:50px;
    box-shadow:var(--shadow);
    cursor:pointer;
    font-weight:600;
}
.mobile-menu{
    display:none;
    position:fixed;
    bottom:0;
    left:0;
    right:0;
    background:var(--card);
    box-shadow:0 -5px 20px rgba(0,0,0,.2);
    padding:10px;
    display:flex;
    justify-content:space-around;
    z-index:20;
}
.mobile-menu button{
    border:none;
    background:none;
    font-weight:600;
    cursor:pointer;
    color:var(--text);
}
.mobile-menu button.active{color:var(--primary); font-weight:700;}
@media(max-width:900px){
    .sidebar{display:none}
    .mobile-menu{display:flex}
}
</style>
</head>
<body>

<button class="theme-toggle" onclick="toggleTheme()">🌙</button>

<div class="app">
    <!-- Sidebar -->
    <div class="sidebar">
        <h2>All Menu</h2>

        <?php if($userRole==='admin'): ?>
            <button class="menu-btn" onclick="openPage(this,'branches.php')">🏢 Branch</button>
            <button class="menu-btn" onclick="openPage(this,'products.php')">📦 Products</button>
            <button class="menu-btn" onclick="openPage(this,'sale_order.php')">🛒 Sale / Order</button>
            <button class="menu-btn" onclick="openPage(this,'receipt.php')">🧾 Receipt / POS</button>
            <button class="menu-btn" onclick="openPage(this,'dashboard.php')">📊 Dashboard & Report</button>
            <button class="menu-btn" onclick="openPage(this,'orders.php')">📜 Order History</button>
            <button class="menu-btn" onclick="openPage(this,'sales_system.php')">🗄 Data Storage & Safety</button>
        <?php else: ?>
            <button class="menu-btn" onclick="openPage(this,'sale_order.php')">🛒 Sale / order</button>
            <button class="menu-btn" onclick="openPage(this,'receipt.php')">🧾 Receipt / POS</button>
            <button class="menu-btn" onclick="openPage(this,'orders.php')">📜 Orders History</button>
        <?php endif; ?>

        <a href="logout.php"><button class="logout">Logout</button></a>
    </div>

    <!-- Content -->
    <div class="content">
        <div class="frame-box">
            <div class="loader" id="loader"><div class="spinner"></div></div>
            <iframe id="mainFrame"></iframe>
        </div>
    </div>
</div>

<!-- Mobile Menu -->
<div class="mobile-menu">
    <button onclick="openPage(null,'receipt.php')">🧾POS</button>
    <button onclick="openPage(null,'sale_order.php')">🛒Sales / Order</button>
    <button onclick="openPage(null,'orders.php')">📜History</button>
</div>

<script>
const frame = document.getElementById('mainFrame');
const loader = document.getElementById('loader');
const mobileBtns = document.querySelectorAll('.mobile-menu button');

// Open iframe page
function openPage(btn,url){
    loader.style.display='flex';
    frame.src=url;
    localStorage.setItem('lastPage', url);

    // Sidebar active
    document.querySelectorAll('.menu-btn').forEach(b=>b.classList.remove('active'));
    if(btn && btn.classList.contains('menu-btn')) btn.classList.add('active');

    // Mobile active
    mobileBtns.forEach(b=>b.classList.remove('active'));
    if(btn==null){
        mobileBtns.forEach(b=>{
            if(b.getAttribute('onclick')?.includes(url)) b.classList.add('active');
        });
    } else if(btn.closest('.mobile-menu')) btn.classList.add('active');
}

frame.onload = ()=>loader.style.display='none';

// Restore last tab
const last = localStorage.getItem('lastPage');
if(last){
    frame.src = last;
    loader.style.display='flex';
    document.querySelectorAll('.menu-btn').forEach(b=>{
        b.classList.remove('active');
        if(b.getAttribute('onclick')?.includes(last)) b.classList.add('active');
    });
    mobileBtns.forEach(b=>{
        b.classList.remove('active');
        if(b.getAttribute('onclick')?.includes(last)) b.classList.add('active');
    });
} else {
    const firstBtn = document.querySelector('.menu-btn');
    if(firstBtn) firstBtn.click();
}

// Dark theme
function toggleTheme(){
    document.body.classList.toggle('dark');
    localStorage.setItem('theme',
        document.body.classList.contains('dark')?'dark':'light');
}
if(localStorage.getItem('theme')==='dark'){
    document.body.classList.add('dark');
}
</script>

</body>
</html>
