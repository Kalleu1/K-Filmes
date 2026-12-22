import gsap from 'gsap';

export default function playScoobyShadowChase(overlay, onComplete) {
    const runner = overlay.querySelector('.scooby-runner');
    const dog = overlay.querySelector('.scooby-dog');
    const contactShadow = overlay.querySelector('.scooby-contact-shadow');
    const ears = overlay.querySelector('.scooby-ears');
    const tail = overlay.querySelector('.scooby-tail');
    const frontNear = overlay.querySelector('.scooby-leg--front-near');
    const frontFar = overlay.querySelector('.scooby-leg--front-far');
    const backNear = overlay.querySelector('.scooby-leg--back-near');
    const backFar = overlay.querySelector('.scooby-leg--back-far');
    const dusts = overlay.querySelectorAll('.scooby-dust');
    const monster = overlay.querySelector('.scooby-monster');
    const monsterBody = overlay.querySelector('.scooby-monster-body');
    const monsterArms = overlay.querySelector('.scooby-monster-arms');

    if (!runner || !dog || !frontNear || !backNear) {
        onComplete?.();
        return;
    }

    const stageWidth = Math.max(320, overlay.clientWidth || window.innerWidth || 960);
    const runnerWidth = Math.max(150, runner.clientWidth || 210);
    const monsterWidth = monster ? Math.max(150, monster.clientWidth || 200) : 200;

    // Da direita para a esquerda rente ao chão do banner
    const startScoobyX = stageWidth + 24;
    const endScoobyX = -(runnerWidth + 190);
    const startMonsterX = stageWidth + runnerWidth * 0.88 + 90;
    const endMonsterX = -(monsterWidth + 40);

    const runDuration = stageWidth < 640 ? 1.75 : 2.05;
    const strideHalf = 0.115;
    const strideRepeats = Math.ceil(runDuration / strideHalf) + 2;

    gsap.set(overlay, { autoAlpha: 1 });
    gsap.set(runner, { x: startScoobyX, y: 0, autoAlpha: 0.95 });
    if (monster) {
        gsap.set(monster, { x: startMonsterX, y: 0, autoAlpha: 0.9 });
    }

    // Posições iniciais opostas das patas para galope realista no chão
    gsap.set(frontNear, { rotation: 28, svgOrigin: '82 86' });
    gsap.set(frontFar, { rotation: -24, svgOrigin: '82 86' });
    gsap.set(backNear, { rotation: -28, svgOrigin: '150 82' });
    gsap.set(backFar, { rotation: 22, svgOrigin: '150 82' });
    if (ears) gsap.set(ears, { rotation: -8, svgOrigin: '67 35' });
    if (tail) gsap.set(tail, { rotation: -6, svgOrigin: '164 73' });

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    // Travessia horizontal no chão: direita -> esquerda
    tl.to(runner, {
        x: endScoobyX,
        duration: runDuration,
        ease: 'none',
    }, 0.04);

    // Ciclo de galope das patas tocando o solo (sem flutuar)
    tl.to(frontNear, {
        rotation: -32,
        duration: strideHalf,
        repeat: strideRepeats,
        yoyo: true,
        ease: 'sine.inOut',
    }, 0)
        .to(frontFar, {
            rotation: 30,
            duration: strideHalf,
            repeat: strideRepeats,
            yoyo: true,
            ease: 'sine.inOut',
        }, 0)
        .to(backNear, {
            rotation: 30,
            duration: strideHalf,
            repeat: strideRepeats,
            yoyo: true,
            ease: 'sine.inOut',
        }, 0)
        .to(backFar, {
            rotation: -26,
            duration: strideHalf,
            repeat: strideRepeats,
            yoyo: true,
            ease: 'sine.inOut',
        }, 0)
        .to(dog, {
            y: -4.5,
            rotation: 1.8,
            svgOrigin: '115 88',
            duration: strideHalf,
            repeat: strideRepeats,
            yoyo: true,
            ease: 'sine.inOut',
        }, 0);

    if (contactShadow) {
        tl.to(contactShadow, {
            scaleX: 0.88,
            opacity: 0.65,
            svgOrigin: '114 133',
            duration: strideHalf,
            repeat: strideRepeats,
            yoyo: true,
            ease: 'sine.inOut',
        }, 0);
    }

    if (ears) {
        tl.to(ears, {
            rotation: 14,
            duration: strideHalf,
            repeat: strideRepeats,
            yoyo: true,
            ease: 'sine.inOut',
        }, 0.03);
    }

    if (tail) {
        tl.to(tail, {
            rotation: 12,
            duration: strideHalf,
            repeat: strideRepeats,
            yoyo: true,
            ease: 'sine.inOut',
        }, 0.02);
    }

    if (dusts.length > 0) {
        tl.fromTo(dusts, {
            scale: 0.45,
            opacity: 0.72,
            x: 0,
            y: 0,
        }, {
            scale: 1.35,
            opacity: 0,
            x: 18,
            y: -6,
            duration: strideHalf * 2,
            stagger: 0.05,
            repeat: Math.ceil(strideRepeats / 2),
            ease: 'power1.out',
        }, 0.05);
    }

    // Monstro em sombra perseguindo logo atrás pela mesma linha do chão
    if (monster) {
        tl.to(monster, {
            x: endMonsterX,
            duration: runDuration + 0.14,
            ease: 'none',
        }, 0.2);

        if (monsterBody) {
            tl.to(monsterBody, {
                y: -5,
                rotation: -2.2,
                svgOrigin: '112 115',
                duration: 0.16,
                repeat: Math.ceil(runDuration / 0.16),
                yoyo: true,
                ease: 'sine.inOut',
            }, 0.2);
        }

        if (monsterArms) {
            tl.to(monsterArms, {
                rotation: -6,
                x: -4,
                svgOrigin: '88 68',
                duration: 0.18,
                repeat: Math.ceil(runDuration / 0.18),
                yoyo: true,
                ease: 'sine.inOut',
            }, 0.2);
        }
    }

    tl.to(overlay, {
        autoAlpha: 0,
        duration: 0.36,
        ease: 'power2.in',
    }, runDuration + 0.08);
}
