import sys
import json
import mysql.connector
import logging
from dotenv import load_dotenv
import os

# Carregar variáveis de ambiente
load_dotenv()

# Configurar logging
logging.basicConfig(
    filename='logs/app.log',
    level=logging.INFO,
    format='%(asctime)s - %(message)s',
    datefmt='%Y-%m-%d %H:%M:%S'
)

# Credenciais do banco de dados
DB_HOST = os.getenv('DB_HOST', 'localhost')
DB_NAME = os.getenv('DB_NAME', 'aldalara_connect')
DB_USER = os.getenv('DB_USER', 'root')
DB_PASS = os.getenv('DB_PASS', '')

def connect_db():
    try:
        conn = mysql.connector.connect(
            host=DB_HOST,
            database=DB_NAME,
            user=DB_USER,
            password=DB_PASS
        )
        logging.info("Bot Assistant: Connected to database")
        return conn
    except mysql.connector.Error as err:
        logging.error(f"Bot Assistant: Error connecting to database - {err}")
        return None

def get_courses():
    conn = connect_db()
    if not conn:
        return []
    try:
        cursor = conn.cursor(dictionary=True)
        cursor.execute('SELECT name FROM courses ORDER BY name')
        courses = cursor.fetchall()
        cursor.close()
        conn.close()
        return [course['name'] for course in courses]
    except mysql.connector.Error as err:
        logging.error(f"Bot Assistant: Error fetching courses - {err}")
        return []

def get_user_points(user_id):
    conn = connect_db()
    if not conn:
        return None
    try:
        cursor = conn.cursor(dictionary=True)
        cursor.execute('SELECT points FROM users WHERE id = %s AND type = "Aluno"', (user_id,))
        result = cursor.fetchone()
        cursor.close()
        conn.close()
        return result['points'] if result else None
    except mysql.connector.Error as err:
        logging.error(f"Bot Assistant: Error fetching points for user {user_id} - {err}")
        return None

def process_question(question, user_id=None):
    question = question.lower().strip()
    response = {"answer": "", "status": "success"}

    if "acessar materiais" in question:
        response["answer"] = "Para acessar materiais, vá para a página 'Materiais' no painel ou escaneie o QR code do material desejado na página 'QR Code'."
    elif "ganhar pontos" in question:
        response["answer"] = "Você ganha pontos ao completar atividades, fazer download de materiais ou participar de quizzes. Verifique o ranking para sua posição!"
        if user_id:
            points = get_user_points(user_id)
            if points is not None:
                response["answer"] += f" Você tem atualmente {points} pontos."
            else:
                response["answer"] += " Não foi possível verificar seus pontos."
    elif "cursos disponíveis" in question:
        courses = get_courses()
        if courses:
            response["answer"] = "Cursos disponíveis: " + ", ".join(courses) + ". Acesse a página 'Cursos' para mais detalhes."
        else:
            response["answer"] = "Nenhum curso disponível no momento."
    elif "perfil" in question:
        response["answer"] = "Para editar seu perfil, vá para a página 'Perfil' e atualize seu nome, email, senha ou avatar."
    else:
        response["answer"] = "Desculpe, não entendi sua pergunta. Tente perguntas como 'Como acessar materiais?' ou 'Quais cursos estão disponíveis?'."
        response["status"] = "unknown"

    logging.info(f"Bot Assistant: Processed question '{question}' for user_id {user_id or 'None'} - Response: {response['answer']}")
    return response

if __name__ == "__main__":
    if len(sys.argv) < 2:
        print(json.dumps({"error": "Por favor, forneça uma pergunta como argumento."}))
        sys.exit(1)

    question = sys.argv[1]
    user_id = sys.argv[2] if len(sys.argv) > 2 else None

    response = process_question(question, user_id)
    print(json.dumps(response))