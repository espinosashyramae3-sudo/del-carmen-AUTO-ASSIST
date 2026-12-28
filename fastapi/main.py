from fastapi import FastAPI, HTTPException
import pymysql
import os
from dotenv import load_dotenv

# Load environment variables from .env
load_dotenv()

# Create FastAPI application
app = FastAPI(
    title="Del Carmen Poblacion Auto Assist API",
    description="API integration for the Auto Assist system",
    version="1.0.0"
)


# Database connection
def get_db_connection():
    try:
        return pymysql.connect(
            host=os.getenv("DB_HOST"),
            user=os.getenv("DB_USER"),
            password=os.getenv("DB_PASSWORD"),
            database=os.getenv("DB_NAME"),
            port=int(os.getenv("DB_PORT", 3306)),
            cursorclass=pymysql.cursors.DictCursor
        )

    except pymysql.MySQLError:
        raise HTTPException(
            status_code=500,
            detail="Database connection failed"
        )


# Home endpoint
@app.get("/")
def home():
    return {
        "message": "Del Carmen Poblacion Auto Assist API is running"
    }


# Get available customer-facing services from MySQL
@app.get("/api/services")
def get_services():
    connection = get_db_connection()

    try:
        with connection.cursor() as cursor:
            cursor.execute("""
                SELECT
                    service_id,
                    service_name,
                    category,
                    description,
                    base_price,
                    service_image,
                    estimated_duration,
                    vehicle_compatibility,
                    service_includes,
                    service_notes,
                    availability,
                    display_order
                FROM services
                WHERE deleted_at IS NULL
                  AND availability = 'available'
                  AND LOWER(TRIM(service_name)) <> 'delete service - admin only'
                ORDER BY display_order ASC, service_id ASC
            """)

            rows = cursor.fetchall()

        services = []

        for row in rows:
            image_path = row["service_image"] or ""

            services.append({
                "id": int(row["service_id"]),
                "name": row["service_name"],
                "category": row["category"],
                "description": row["description"] or "",
                "price": float(row["base_price"] or 0),
                "image": image_path,
                "imageUrl": "../../" + image_path if image_path else "",
                "duration": row["estimated_duration"] or "",
                "vehicle": row["vehicle_compatibility"] or "",
                "includes": row["service_includes"] or "",
                "notes": row["service_notes"] or "",
                "availability": row["availability"],
                "displayOrder": int(row["display_order"] or 0)
            })

        return {
            "success": True,
            "message": "Services retrieved successfully",
            "total": len(services),
            "data": services
        }

    except pymysql.MySQLError:
        raise HTTPException(
            status_code=500,
            detail="Unable to retrieve services"
        )

    finally:
        connection.close()