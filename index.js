const videoitem = document.querySelectorAll('.video-item');
const enrolledcourses = document.querySelector('.enrolled-courses');
const themebutton = document.getElementById('theme-btn');
const body = document.body;

window.addEventListener('load', () => {

    videoitem.forEach(item => {
        item.addEventListener('click', () => {
            const enrollbutton = item.querySelector('.enroll-btn');
            enrollbutton.textContent = 'RESUME';
            enrolledcourses.appendChild(item);


        });
        
    });

    

    themebutton.addEventListener("click", () => {
        if(themebutton.className === "light"){
            themebutton.className = "dark";
            body.className = "light";
            setCookie("theme", "light", 360);

        }
        else if(themebutton.className === "dark"){
            themebutton.className = "light";
            body.className = "dark";
            setCookie("theme", "dark", 360);
            
        }
    });

     function setCookie(name, value, days) {
        let expires = "";
        if (days) {
        let date = new Date();
        date.setTime(date.getTime() + days * 24 * 60 * 60 * 1000);
        expires = "; expires=" + date.toUTCString();
    }
    document.cookie = name + "=" + (value || "") + expires + "; path=/";
  }

});

