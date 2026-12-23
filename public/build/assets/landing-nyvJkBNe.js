document.querySelectorAll(".menu a").forEach(e=>{e.addEventListener("click",()=>e.closest("details").removeAttribute("open"))});
