
import { initializeApp } from "https://www.gstatic.com/firebasejs/11.6.0/firebase-app.js";

import {
  getAuth,
  GoogleAuthProvider,
  signInWithPopup
} from "https://www.gstatic.com/firebasejs/11.6.0/firebase-auth.js";

// НАСТОЯЩАЯ КОНФИГУРАЦИЯ FIREBASE
const firebaseConfig = {
  apiKey: "AIzaSyBC_HyoWSKQ6rqXvIfndat4U4JPDpH_Ljo",
  authDomain: "culinary-assistant-14837.firebaseapp.com",
  projectId: "culinary-assistant-14837",
  storageBucket: "culinary-assistant-14837.firebasestorage.app",
  messagingSenderId: "447089994122",
  appId: "1:447089994122:web:80c67a6e867596bc5e0073",
  measurementId: "G-Y7Q6JXWKCD"
};

const app = initializeApp(firebaseConfig);
const auth = getAuth(app);

// ФОРМАТ ЦЕНЫ
const money = n =>
  new Intl.NumberFormat("ru-RU").format(n) + " ₸";

// ЭЛЕМЕНТЫ КАЛЬКУЛЯТОРА
const checks = [...document.querySelectorAll(".service-check")];
const totalEl = document.getElementById("totalPrice");
const calcMessage = document.getElementById("calcMessage");
const saveBtn = document.getElementById("saveCalculationBtn");

let lastTotal = 0;
let lastServices = [];
let isSaving = false;

// АВТОМАТИЧЕСКИЙ РАСЧЁТ
function calculate() {
  lastServices = checks
    .filter(check => check.checked)
    .map(check => ({
      name: check.dataset.name,
      price: Number(check.value)
    }));

  lastTotal = lastServices.reduce(
    (sum, service) => sum + service.price,
    0
  );

  if (totalEl) {
    totalEl.textContent = money(lastTotal);
  }

  if (saveBtn) {
    saveBtn.disabled = lastServices.length === 0 || isSaving;
  }

  const bookingService = document.getElementById("bookingService");

  if (bookingService) {
    bookingService.value = lastServices
      .map(service => service.name)
      .join(" + ");
  }

  if (calcMessage) {
    calcMessage.textContent = lastTotal
      ? "Стоимость рассчитана. Можно сохранить расчёт."
      : "Выберите хотя бы одну услугу.";
  }
}

checks.forEach(check => {
  check.addEventListener("change", calculate);
});

calculate();

// СОХРАНЕНИЕ РАСЧЁТА
if (saveBtn) {
  saveBtn.addEventListener("click", async () => {
    if (!lastTotal || !lastServices.length || isSaving) return;

    isSaving = true;
    saveBtn.disabled = true;

    if (calcMessage) {
      calcMessage.textContent = "Сохраняем расчёт...";
    }

    const result = await post("save.php", {
      action: "calculation",
      services: lastServices
    });

    if (calcMessage) {
      calcMessage.textContent = result.message;
    }

    isSaving = false;
    saveBtn.disabled = lastServices.length === 0;
  });
}

// ЗАПИСЬ К БАРБЕРУ
const bookBtn = document.getElementById("bookBtn");

if (bookBtn) {
  bookBtn.addEventListener("click", async () => {
    const serviceEl = document.getElementById("bookingService");
    const dateEl = document.getElementById("bookingDate");
    const timeEl = document.getElementById("bookingTime");
    const commentEl = document.getElementById("bookingComment");
    const message = document.getElementById("bookingMessage");

    if (!serviceEl || !dateEl || !timeEl || !commentEl || !message) {
      console.error("Не найдены поля формы записи.");
      return;
    }

    const payload = {
      action: "appointment",
      service: serviceEl.value.trim(),
      date: dateEl.value,
      time: timeEl.value,
      comment: commentEl.value.trim()
    };

    message.textContent = "Отправляем заявку...";

    const result = await post("save.php", payload);
    message.textContent = result.message;
  });
}

// ОТПРАВКА ДАННЫХ НА PHP
async function post(url, body) {
  try {
    const response = await fetch(url, {
      method: "POST",
      headers: {
        "Content-Type": "application/json"
      },
      body: JSON.stringify(body),
      credentials: "same-origin"
    });

    const data = await response.json();

    return {
      success: response.ok && data.success,
      message: data.message || "Ошибка."
    };

  } catch (error) {
    console.error(error);

    return {
      success: false,
      message: "Не удалось связаться с сервером."
    };
  }
}

// ВХОД ЧЕРЕЗ GOOGLE
const loginButton = document.getElementById("googleLogin");

if (loginButton) {
  loginButton.addEventListener("click", async () => {
    loginButton.disabled = true;

    try {
      const provider = new GoogleAuthProvider();

      provider.setCustomParameters({
        prompt: "select_account"
      });

      const credential = await signInWithPopup(auth, provider);
      const idToken = await credential.user.getIdToken();

      const result = await post("auth.php", {
        idToken: idToken
      });

      if (!result.success) {
        throw new Error(result.message);
      }

      alert(result.message);
      location.reload();

    } catch (error) {
      console.error("Google login:", error);
      alert("Ошибка входа: " + error.message);
      loginButton.disabled = false;
    }
  });
}
