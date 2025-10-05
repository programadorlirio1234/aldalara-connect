import os
import mysql.connector
import logging
from dotenv import load_dotenv

# Load environment variables from .env file
load_dotenv()

# Configure logging to match PHP logs
logging.basicConfig(
    filename='logs/app.log',  # Shared log file with PHP
    level=logging.INFO,
    format='%(asctime)s - %(message)s',
    datefmt='%Y-%m-%d %H:%M:%S'
)

# Database credentials from .env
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
        logging.info("Connected to database successfully")
        return conn
    except mysql.connector.Error as err:
        logging.error(f"Error connecting to database: {err}")
        return None

def sync_leaderboard():
    conn = connect_db()
    if not conn:
        return False

    try:
        cursor = conn.cursor()
        # Fetch all pupils sorted by points DESC
        cursor.execute('SELECT id, points FROM users WHERE type = "Aluno" ORDER BY points DESC')
        pupils = cursor.fetchall()

        # Update leaderboard table
        cursor.execute('TRUNCATE TABLE leaderboard')  # Clear existing
        position = 1
        for user_id, points in pupils:
            cursor.execute('INSERT INTO leaderboard (user_id, points, position) VALUES (%s, %s, %s)',
                           (user_id, points, position))
            position += 1

        conn.commit()
        logging.info("Leaderboard synchronized successfully")
        return True
    except mysql.connector.Error as err:
        logging.error(f"Error syncing leaderboard: {err}")
        return False
    finally:
        cursor.close()
        conn.close()

def generate_usage_report():
    conn = connect_db()
    if not conn:
        return None

    try:
        cursor = conn.cursor(dictionary=True)
        # Example report: total users, total courses, total materials
        cursor.execute('SELECT COUNT(*) AS total_users FROM users')
        total_users = cursor.fetchone()['total_users']

        cursor.execute('SELECT COUNT(*) AS total_courses FROM courses')
        total_courses = cursor.fetchone()['total_courses']

        cursor.execute('SELECT COUNT(*) AS total_materials FROM materials')
        total_materials = cursor.fetchone()['total_materials']

        report = {
            'total_users': total_users,
            'total_courses': total_courses,
            'total_materials': total_materials
        }
        logging.info("Usage report generated successfully")
        return report
    except mysql.connector.Error as err:
        logging.error(f"Error generating usage report: {err}")
        return None
    finally:
        cursor.close()
        conn.close()

if __name__ == "__main__":
    # Run sync leaderboard
    sync_success = sync_leaderboard()
    print("Leaderboard sync:", "Success" if sync_success else "Failed")

    # Run report and print
    report = generate_usage_report()
    if report:
        print("Usage Report:")
        print(f"Total Users: {report['total_users']}")
        print(f"Total Courses: {report['total_courses']}")
        print(f"Total Materials: {report['total_materials']}")
    else:
        print("Failed to generate report")