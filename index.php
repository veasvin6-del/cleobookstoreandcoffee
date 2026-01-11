<?php
session_start();

$introImages = ["1.png","2.png","3.png","4.png","5.png","6.png","7.png"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Intro Step Fullscreen Auto</title>
<style>
/* ===== Fullscreen Overlay ===== */
#introStep {
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,0.85);
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  z-index: 9999;
  overflow: hidden;
}
/* ===== Slider Container ===== */
.slider {
  width: 100%;
  max-width: 100vw;
  height: 100%;
  display: flex;
  justify-content: center;
  align-items: center;
  position: relative;
}
.slider img {
  max-width: 100%;
  max-height: 100%;
  border-radius: 20px;
  transition: opacity 0.3s ease;
  opacity: 1;
  object-fit: contain;
}
/* ===== Dots ===== */
.dots {
  margin-top: 20px;
  display: flex;
  justify-content: center;
  gap: 12px;
}
.dot {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background: #ccc;
  cursor: pointer;
  transition: all 0.3s;
}
.dot.active { background: #198754; transform: scale(1.3); }
/* ===== Continue Button ===== */
#continueBtn {
  margin-top: 25px;
  padding: 14px 28px;
  border: none;
  border-radius: 12px;
  background: #198754;
  color: #fff;
  font-weight: 700;
  cursor: pointer;
  font-size: 18px;
  transition: background 0.2s;
}
#continueBtn:hover { background: #fff; }
</style>
</head>
<body>
<div id="introStep">
  <div class="slider" id="slider">
    <img id="stepImage" src="<?php echo $introImages[0]; ?>" alt="Step Image">
  </div>
  <div class="dots" id="dots"></div>
  <button id="continueBtn">Continue</button>
</div>
<script>
const images = <?php echo json_encode($introImages); ?>;
let current = 0;
const stepImage = document.getElementById("stepImage");
const continueBtn = document.getElementById("continueBtn");
const dotsContainer = document.getElementById("dots");
const slider = document.getElementById("slider");
images.forEach((_, i)=>{
    const dot = document.createElement("div");
    dot.classList.add("dot");
    dot.onclick=()=>{ current=i; updateSlider(); };
    dotsContainer.appendChild(dot);
});
function updateSlider(){
    stepImage.style.opacity=0;
    setTimeout(()=>{ stepImage.src=images[current]; stepImage.style.opacity=1; },200);
    const dots=document.querySelectorAll(".dot");
    dots.forEach((d,i)=>d.classList.toggle("active", i===current));
}
setInterval(()=>{
    current = (current + 1) % images.length;
    updateSlider();
}, 3000);
let startX=0, isDragging=false;
slider.addEventListener("mousedown", e=>{ startX=e.clientX; isDragging=true; });
slider.addEventListener("mouseup", e=>{
    if(!isDragging) return;
    let diff = e.clientX - startX;
    if(diff>50 && current>0) current--;
    if(diff<-50 && current<images.length-1) current++;
    updateSlider();
    isDragging=false;
});
slider.addEventListener("mouseleave", ()=>{ isDragging=false; });
slider.addEventListener("touchstart", e=>{ startX=e.touches[0].clientX; isDragging=true; });
slider.addEventListener("touchend", e=>{
    if(!isDragging) return;
    let diff=e.changedTouches[0].clientX-startX;
    if(diff>50 && current>0) current--;
    if(diff<-50 && current<images.length-1) current++;
    updateSlider();
    isDragging=false;
});
continueBtn.onclick=()=>{ window.location.href="login.php"; };
updateSlider();
</script>
</body>
</html>
