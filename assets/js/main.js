/* ==========================================================================
   GONURI SOFT - Interactividad y Animaciones Tecnológicas
   ========================================================================== */

document.addEventListener('DOMContentLoaded', () => {
  initScrollUI();
  initMobileMenu();
  initTechCanvas();
  initLiveCodeTyping();
  initRevealAnimations();
  initCounters();
  initSpotlightCards();
  initModelsTabs();
  initContactForm();
  setCurrentYear();
});

/* 1. Barra de progreso y Navbar dinámico */
function initScrollUI() {
  const navbar = document.getElementById('navbar');
  const progressBar = document.getElementById('scrollProgress');

  const onScroll = () => {
    const scrollY = window.scrollY;
    if (navbar) {
      navbar.classList.toggle('is-scrolled', scrollY > 30);
    }
    if (progressBar) {
      const docHeight = document.documentElement.scrollHeight - window.innerHeight;
      const progress = docHeight > 0 ? (scrollY / docHeight) * 100 : 0;
      progressBar.style.width = `${Math.min(100, Math.max(0, progress))}%`;
    }
  };

  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();
}

/* 2. Menú móvil */
function initMobileMenu() {
  const toggle = document.getElementById('navToggle');
  const nav = document.getElementById('navMenu');
  if (!toggle || !nav) return;

  const closeMenu = () => {
    nav.classList.remove('is-open');
    toggle.setAttribute('aria-expanded', 'false');
  };

  toggle.addEventListener('click', () => {
    const isOpen = nav.classList.toggle('is-open');
    toggle.setAttribute('aria-expanded', String(isOpen));
  });

  nav.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', closeMenu);
  });
}

/* 3. Red neuronal / partículas tecnológicas en Canvas */
function initTechCanvas() {
  const canvas = document.getElementById('techCanvas');
  if (!canvas) return;

  const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (prefersReduced) return;

  const ctx = canvas.getContext('2d');
  let width = 0;
  let height = 0;
  let particles = [];
  const mouse = { x: null, y: null, radius: 140 };

  const resize = () => {
    width = canvas.width = canvas.offsetWidth;
    height = canvas.height = canvas.offsetHeight;
    const count = Math.min(72, Math.max(28, Math.floor((width * height) / 18000)));
    particles = Array.from({ length: count }, () => ({
      x: Math.random() * width,
      y: Math.random() * height,
      vx: (Math.random() - 0.5) * 0.55,
      vy: (Math.random() - 0.5) * 0.55,
      size: Math.random() * 2 + 1.2,
    }));
  };

  window.addEventListener('resize', resize);
  resize();

  canvas.parentElement.addEventListener('mousemove', (e) => {
    const rect = canvas.getBoundingClientRect();
    mouse.x = e.clientX - rect.left;
    mouse.y = e.clientY - rect.top;
  });

  canvas.parentElement.addEventListener('mouseleave', () => {
    mouse.x = null;
    mouse.y = null;
  });

  const draw = () => {
    ctx.clearRect(0, 0, width, height);

    for (let i = 0; i < particles.length; i++) {
      const p = particles[i];
      p.x += p.vx;
      p.y += p.vy;

      if (p.x < 0 || p.x > width) p.vx *= -1;
      if (p.y < 0 || p.y > height) p.vy *= -1;

      // Interacción suave con el cursor
      if (mouse.x !== null && mouse.y !== null) {
        const dx = mouse.x - p.x;
        const dy = mouse.y - p.y;
        const dist = Math.hypot(dx, dy);
        if (dist < mouse.radius && dist > 0) {
          p.x -= (dx / dist) * 0.8;
          p.y -= (dy / dist) * 0.8;
        }
      }

      ctx.beginPath();
      ctx.arc(p.x, p.y, p.size, 0, Math.PI * 2);
      ctx.fillStyle = 'rgba(226, 232, 240, 0.55)';
      ctx.fill();

      for (let j = i + 1; j < particles.length; j++) {
        const p2 = particles[j];
        const dist = Math.hypot(p.x - p2.x, p.y - p2.y);
        if (dist < 135) {
          const alpha = (1 - dist / 135) * 0.35;
          ctx.beginPath();
          ctx.moveTo(p.x, p.y);
          ctx.lineTo(p2.x, p2.y);
          ctx.strokeStyle = `rgba(37, 99, 235, ${alpha})`;
          ctx.lineWidth = 1;
          ctx.stroke();
        }
      }
    }

    requestAnimationFrame(draw);
  };

  draw();
}

/* 4. Simulación de escritura de código en vivo */
function initLiveCodeTyping() {
  const target = document.getElementById('liveCodeDisplay');
  if (!target) return;

  const snippets = [
`// Arquitectura Gonuri Soft
const solucion = await GonuriCore.deploy({
  tipo: "Software a la Medida",
  nube: "Alta Disponibilidad",
  seguridad: "Cifrado TLS 1.3",
  estado: "Operativo 24/7"
});`,
`// Plataforma SaaS en Alquiler
export async function activarSuscripcion(empresa) {
  return await SaaSCloud.provision({
    cliente: empresa.nombre,
    actualizaciones: "Automáticas",
    respaldo: "Diario en la Nube"
  });
}`,
`// Desarrollo Web Corporativo
const sitioWeb = WebEngine.build({
  rendimiento: "100/100",
  adaptable: ["Móvil", "Tablet", "Escritorio"],
  seo: "Optimizado"
});`
  ];

  let snippetIndex = 0;
  let charIndex = 0;
  let isDeleting = false;

  const tick = () => {
    const currentText = snippets[snippetIndex];

    if (!isDeleting) {
      charIndex++;
      target.textContent = currentText.slice(0, charIndex);
      if (charIndex === currentText.length) {
        isDeleting = true;
        setTimeout(tick, 2200);
        return;
      }
      setTimeout(tick, 26);
    } else {
      charIndex -= 2;
      target.textContent = currentText.slice(0, Math.max(0, charIndex));
      if (charIndex <= 0) {
        isDeleting = false;
        snippetIndex = (snippetIndex + 1) % snippets.length;
        setTimeout(tick, 350);
        return;
      }
      setTimeout(tick, 12);
    }
  };

  tick();
}

/* 5. Animaciones de aparición al hacer scroll */
function initRevealAnimations() {
  const elements = document.querySelectorAll('[data-reveal]');
  if (!elements.length) return;

  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          const delay = Number(entry.target.dataset.delay || 0);
          setTimeout(() => {
            entry.target.classList.add('is-visible');
          }, delay);
          observer.unobserve(entry.target);
        }
      });
    },
    { threshold: 0.14 }
  );

  elements.forEach((el) => observer.observe(el));
}

/* 6. Contadores numéricos animados */
function initCounters() {
  const counters = document.querySelectorAll('[data-counter]');
  if (!counters.length) return;

  const animateCounter = (el) => {
    const targetVal = parseFloat(el.dataset.counter);
    const suffix = el.dataset.suffix || '';
    const isDecimal = String(el.dataset.counter).includes('.');
    const duration = 1400;
    const start = performance.now();

    const step = (now) => {
      const progress = Math.min((now - start) / duration, 1);
      const eased = 1 - Math.pow(1 - progress, 3);
      const current = targetVal * eased;
      el.textContent = (isDecimal ? current.toFixed(1) : Math.round(current)) + suffix;
      if (progress < 1) {
        requestAnimationFrame(step);
      } else {
        el.textContent = el.dataset.counter + suffix;
      }
    };

    requestAnimationFrame(step);
  };

  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          animateCounter(entry.target);
          observer.unobserve(entry.target);
        }
      });
    },
    { threshold: 0.5 }
  );

  counters.forEach((c) => observer.observe(c));
}

/* 7. Efecto spotlight en tarjetas de servicios */
function initSpotlightCards() {
  document.querySelectorAll('.spotlight-card').forEach((card) => {
    card.addEventListener('mousemove', (e) => {
      const rect = card.getBoundingClientRect();
      card.style.setProperty('--mouse-x', `${e.clientX - rect.left}px`);
      card.style.setProperty('--mouse-y', `${e.clientY - rect.top}px`);
    });
  });
}

/* 8. Pestañas interactivas de Modalidades */
function initModelsTabs() {
  const tabs = document.querySelectorAll('.model-tab');
  const panel = document.getElementById('modelPanel');
  if (!tabs.length || !panel) return;

  const data = {
    custom: {
      badge: 'Propiedad Exclusiva',
      title: 'Software diseñado exactamente para su forma de trabajar',
      desc: 'Ideal para empresas con procesos propios que requieren control total sobre sus datos, integraciones específicas y una herramienta que evolucione al ritmo de su negocio.',
      highlights: [
        { strong: 'Cero limitaciones', span: 'Cada pantalla y función responde a una necesidad real de su equipo.' },
        { strong: 'Integración total', span: 'Conectamos el nuevo sistema con sus herramientas contables o administrativas actuales.' },
        { strong: 'Escalabilidad garantizada', span: 'Arquitectura preparada para crecer en usuarios, sucursales y volumen de datos.' },
      ],
      archTop: 'Requisitos de su Empresa',
      archCenter: 'Ingeniería Gonuri Soft',
      archBottom: 'Sistema Exclusivo en Producción',
    },
    saas: {
      badge: 'Alquiler en la Nube (SaaS)',
      title: 'Software listo para operar mediante suscripción flexible',
      desc: 'Comience a utilizar plataformas modernas sin comprar servidores ni pagar licencias costosas por adelantado. Nosotros administramos la infraestructura y el soporte.',
      highlights: [
        { strong: 'Puesta en marcha inmediata', span: 'Acceda desde cualquier navegador con credenciales seguras en poco tiempo.' },
        { strong: 'Costos predecibles', span: 'Planes mensuales o anuales claros, sin gastos ocultos de mantenimiento.' },
        { strong: 'Actualizaciones continuas', span: 'Mejoras de seguridad, rendimiento y nuevas funciones incluidas automáticamente.' },
      ],
      archTop: 'Suscripción Activa',
      archCenter: 'Nube Administrada Gonuri Soft',
      archBottom: 'Acceso Multi-Dispositivo 24/7',
    },
    web: {
      badge: 'Presencia Digital Profesional',
      title: 'Páginas web elegantes, rápidas y orientadas a resultados',
      desc: 'Diseñamos sitios web corporativos, catálogos digitales, portales de clientes y tiendas en línea que proyectan seriedad y confianza en cualquier pantalla.',
      highlights: [
        { strong: 'Diseño adaptable', span: 'Visualización impecable en teléfonos móviles, tabletas y computadoras.' },
        { strong: 'Velocidad y posicionamiento', span: 'Código optimizado para cargar rápido y destacar en buscadores.' },
        { strong: 'Autogestión sencilla', span: 'Posibilidad de actualizar textos, servicios o productos sin depender de terceros.' },
      ],
      archTop: 'Identidad de su Marca',
      archCenter: 'Diseño & Desarrollo Web',
      archBottom: 'Sitio Web Rápido y Seguro',
    },
  };

  const badgeEl = document.getElementById('modelBadge');
  const titleEl = document.getElementById('modelTitle');
  const descEl = document.getElementById('modelDesc');
  const highlightsEl = document.getElementById('modelHighlights');
  const archTopEl = document.getElementById('archTop');
  const archCenterEl = document.getElementById('archCenter');
  const archBottomEl = document.getElementById('archBottom');

  tabs.forEach((tab) => {
    tab.addEventListener('click', () => {
      const key = tab.dataset.model;
      const content = data[key];
      if (!content || tab.classList.contains('is-active')) return;

      tabs.forEach((t) => {
        t.classList.remove('is-active');
        t.setAttribute('aria-selected', 'false');
      });
      tab.classList.add('is-active');
      tab.setAttribute('aria-selected', 'true');

      panel.classList.add('is-switching');
      setTimeout(() => {
        badgeEl.textContent = content.badge;
        titleEl.textContent = content.title;
        descEl.textContent = content.desc;
        highlightsEl.innerHTML = content.highlights
          .map(
            (h) => `
              <div class="highlight-box">
                <strong>${h.strong}</strong>
                <span>${h.span}</span>
              </div>
            `
          )
          .join('');
        archTopEl.textContent = content.archTop;
        archCenterEl.textContent = content.archCenter;
        archBottomEl.textContent = content.archBottom;
        panel.classList.remove('is-switching');
      }, 180);
    });
  });
}

/* 9. Formulario de contacto */
function initContactForm() {
  const form = document.getElementById('contactForm');
  const feedback = document.getElementById('formFeedback');
  const overlay = document.getElementById('formOverlay');
  const successText = document.getElementById('formSuccessText');
  const resetBtn = document.getElementById('formResetBtn');
  if (!form || !feedback) return;

  const submitBtn = form.querySelector('button[type="submit"]');
  const submitLabel = submitBtn ? submitBtn.querySelector('span') : null;
  const defaultBtnText = submitLabel ? submitLabel.textContent : 'Enviar Solicitud';

  const setOverlayState = (state) => {
    if (!overlay) return;
    overlay.classList.remove('is-sending', 'is-success');
    if (state) {
      overlay.classList.add(state);
      overlay.setAttribute('aria-hidden', 'false');
    } else {
      overlay.setAttribute('aria-hidden', 'true');
    }
  };

  if (resetBtn) {
    resetBtn.addEventListener('click', () => {
      setOverlayState(null);
      feedback.className = 'form-feedback';
      feedback.textContent = '';
    });
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    feedback.className = 'form-feedback';
    feedback.textContent = '';

    const name = form.name.value.trim();
    const company = form.company.value.trim();
    const email = form.email.value.trim();
    const service = form.service.value;
    const message = form.message.value.trim();
    const website = form.website ? form.website.value.trim() : '';

    if (!name || !email || !service || !message) {
      feedback.classList.add('is-error');
      feedback.textContent = 'Por favor, complete todos los campos obligatorios antes de enviar.';
      return;
    }

    const emailValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    if (!emailValid) {
      feedback.classList.add('is-error');
      feedback.textContent = 'Por favor, ingrese un correo electrónico válido.';
      return;
    }

    if (submitBtn) submitBtn.disabled = true;
    if (submitLabel) submitLabel.textContent = 'Enviando...';
    setOverlayState('is-sending');

    try {
      const response = await fetch('api/enviar.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ name, company, email, service, message, website }),
      });

      const result = await response.json();

      if (response.ok && result.ok) {
        if (successText) {
          successText.textContent =
            result.message ||
            `Gracias, ${name}. Hemos recibido su solicitud y nuestro equipo se pondrá en contacto a la brevedad.`;
        }
        setOverlayState('is-success');
        form.reset();
      } else {
        setOverlayState(null);
        feedback.classList.add('is-error');
        feedback.textContent =
          result.message || 'No se pudo enviar la solicitud. Escríbanos a contacto@gonurisoft.com.';
      }
    } catch (err) {
      setOverlayState(null);
      feedback.classList.add('is-error');
      feedback.textContent =
        'No se pudo conectar con el servidor. Por favor escriba directamente a contacto@gonurisoft.com.';
    } finally {
      if (submitBtn) submitBtn.disabled = false;
      if (submitLabel) submitLabel.textContent = defaultBtnText;
    }
  });
}

function setCurrentYear() {
  const yearEl = document.getElementById('currentYear');
  if (yearEl) {
    yearEl.textContent = new Date().getFullYear();
  }
}
