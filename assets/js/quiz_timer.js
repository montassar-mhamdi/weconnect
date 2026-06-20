/**
 * Quiz Timer - Gestion du chronomètre pour les quiz
 */
function QuizTimer(duration, displayId, callback) {
    this.duration = duration;
    this.display = document.getElementById(displayId);
    this.callback = callback;
    this.timer = null;
    this.startTime = null;
    this.remaining = duration;
}

QuizTimer.prototype.start = function() {
    this.startTime = Date.now();
    this.timer = setInterval(this.tick.bind(this), 1000);
    this.tick();
};

QuizTimer.prototype.tick = function() {
    var minutes = Math.floor(this.remaining / 60);
    var seconds = this.remaining % 60;
    
    minutes = minutes < 10 ? '0' + minutes : minutes;
    seconds = seconds < 10 ? '0' + seconds : seconds;
    
    if(this.display) {
        this.display.textContent = minutes + ':' + seconds;
        
        // Changer la couleur selon le temps restant
        if(this.remaining <= 60) {
            this.display.parentElement.className = 'quiz-timer danger';
        } else if(this.remaining <= 300) {
            this.display.parentElement.className = 'quiz-timer warning';
        }
    }
    
    if(this.remaining <= 0) {
        this.stop();
        if(this.callback) {
            this.callback();
        }
    } else {
        this.remaining--;
    }
};

QuizTimer.prototype.stop = function() {
    if(this.timer) {
        clearInterval(this.timer);
        this.timer = null;
    }
};

QuizTimer.prototype.pause = function() {
    if(this.timer) {
        clearInterval(this.timer);
        this.timer = null;
    }
};

QuizTimer.prototype.resume = function() {
    if(!this.timer && this.remaining > 0) {
        this.timer = setInterval(this.tick.bind(this), 1000);
    }
};

