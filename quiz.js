const nextbutton = document.querySelector('.submit-btn');
const progress = document.querySelector('.thumb');
const progressbar = document.querySelector('.scrollbar');
const quizcontainer = document.querySelector('.quiz-container');
const question = quizcontainer.querySelector(".item").offsetWidth + 10;


nextbutton.addEventListener("click", () => {
  quizcontainer.scrollBy({ left: question, behavior: "smooth" });
});

