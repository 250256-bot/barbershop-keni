import os
import asyncio
from aiogram import Bot, Dispatcher, types
from aiogram.filters import CommandStart
from aiogram.types import ReplyKeyboardRemove
from aiogram.utils.keyboard import (
    ReplyKeyboardBuilder,
    InlineKeyboardBuilder
)

TOKEN = "9057846602:AAHzaJQq_G2k2hlILxuof1UEe0I2f4_kP7M"
ADMIN_ID = 8798285269

bot = Bot(token=TOKEN)
dp = Dispatcher()

# ID клиента, которому сейчас отвечает оператор
reply_to_client_id = None


# Старт
@dp.message(CommandStart())
async def start(message: types.Message):

    print("Пользователь:", message.from_user.id)
    print("Администратор:", ADMIN_ID)

    if message.from_user.id == ADMIN_ID:
        await message.answer(
            "Здравствуйте! Вы вошли как оператор Barbershop Keni ✂️\n"
            "Здесь будут появляться сообщения клиентов с кнопкой «Ответить».",
            reply_markup=ReplyKeyboardRemove()
        )
        return

    keyboard = ReplyKeyboardBuilder()
    keyboard.button(text="Связаться с оператором")

    await message.answer(
        "Здравствуйте! Добро пожаловать в Barbershop Keni ✂️\n"
        "Нажмите кнопку ниже, чтобы связаться с оператором.",
        reply_markup=keyboard.as_markup(resize_keyboard=True)
    )


# Нажатие клиентом кнопки связи
@dp.message(lambda message: message.text == "Связаться с оператором")
async def contact_operator(message: types.Message):
    await message.answer("Напишите ваше сообщение оператору.")


# Нажатие оператором кнопки Ответить
@dp.callback_query(lambda c: c.data and c.data.startswith("reply:"))
async def reply_button(callback: types.CallbackQuery):

    global reply_to_client_id

    if callback.from_user.id != ADMIN_ID:
        await callback.answer("Нет доступа.", show_alert=True)
        return

    reply_to_client_id = int(callback.data.split(":")[1])

    await callback.answer()
    await callback.message.answer(
        f"Напишите ответ клиенту {reply_to_client_id}."
    )


# Все текстовые сообщения
@dp.message()
async def messages(message: types.Message):

    global reply_to_client_id

    # Сообщение от оператора
    if message.from_user.id == ADMIN_ID:

        if reply_to_client_id is not None and message.text:
            client_id = reply_to_client_id
            reply_to_client_id = None

            try:
                await bot.send_message(client_id, message.text)
                await message.answer("Ответ отправлен клиенту! ✅")
            except Exception as e:
                print("Ошибка:", e)
                await message.answer("Не удалось отправить ответ.")

        return

    # Сообщение от клиента
    if message.text:
        keyboard = InlineKeyboardBuilder()
        keyboard.button(
            text="Ответить",
            callback_data=f"reply:{message.from_user.id}"
        )

        await bot.send_message(
            ADMIN_ID,
            f"CLIENT_ID: {message.from_user.id}\n"
            f"Клиент: {message.from_user.full_name}\n\n"
            f"{message.text}",
            reply_markup=keyboard.as_markup()
        )

        await message.answer("Ваше сообщение отправлено оператору! ✅")


async def main():
    await dp.start_polling(bot)


if __name__ == "__main__":
    asyncio.run(main())
