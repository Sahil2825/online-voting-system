"""
============================================
FACE VERIFICATION MICROSERVICE
Automatic Face Matching for Online Voting System
============================================

This Flask API provides automatic face verification:
1. /register-face: Extracts face encoding from uploaded image
2. /verify-face: Compares face in video with registered encoding

Technology Stack:
- Flask: Web framework
- face_recognition: Face detection and encoding (built on dlib)
- OpenCV: Video processing
- NumPy: Numerical operations

Author: Secure Online Voting System
Purpose: College Project - Viva Ready
"""

from flask import Flask, request, jsonify
from flask_cors import CORS
import face_recognition
import cv2
import numpy as np
import base64
import os
import pickle
import mysql.connector
from mysql.connector import Error
import json
from datetime import datetime

# Initialize Flask app
app = Flask(__name__)
CORS(app)  # Allow cross-origin requests from PHP backend

# Configuration
FACE_MATCH_THRESHOLD = 0.4  # Lower = stricter (0.0 to 1.0)
# 0.4 means 60% similarity required (distance <= 0.4 = 60%+ match)
# Balanced threshold: Secure enough to reject different faces, but allows for appearance changes
# (hairstyle, facial hair, weight changes, lighting differences, etc.)

# Database configuration (matches PHP connection.php)
DB_CONFIG = {
    'host': 'localhost',
    'user': 'root',
    'password': '',
    'database': 'secure-online-voting'
}

# ============================================
# HELPER FUNCTIONS
# ============================================

def get_db_connection():
    """
    Create and return MySQL database connection
    Returns: MySQL connection object or None on error
    """
    try:
        connection = mysql.connector.connect(**DB_CONFIG)
        return connection
    except Error as e:
        print(f"Database connection error: {e}")
        return None


def encode_face_from_image(image_path):
    """
    Extract face encoding from an image file
    
    Args:
        image_path: Path to the image file
        
    Returns:
        face_encoding: 128-dimensional face encoding array, or None if no face found
    """
    try:
        # Load image using face_recognition library
        image = face_recognition.load_image_file(image_path)
        
        # Find face locations in the image
        face_locations = face_recognition.face_locations(image)
        
        if len(face_locations) == 0:
            # No face detected
            return None
        
        # Extract face encodings (128-dimensional vectors)
        # Using the first face if multiple faces detected
        face_encodings = face_recognition.face_encodings(image, face_locations)
        
        if len(face_encodings) > 0:
            # Return the first face encoding as numpy array
            return face_encodings[0].tolist()  # Convert to list for JSON serialization
        else:
            return None
            
    except Exception as e:
        print(f"Error encoding face from image: {e}")
        return None


def extract_frames_from_video(video_path, max_frames=10):
    """
    Extract frames from video for face detection
    
    Args:
        video_path: Path to the video file
        max_frames: Maximum number of frames to extract
        
    Returns:
        frames: List of frame arrays (numpy arrays)
    """
    frames = []
    try:
        # Open video file using OpenCV
        cap = cv2.VideoCapture(video_path)
        
        if not cap.isOpened():
            return frames
        
        # Get total frames and calculate frame interval
        total_frames = int(cap.get(cv2.CAP_PROP_FRAME_COUNT))
        fps = cap.get(cv2.CAP_PROP_FPS)
        
        if total_frames == 0:
            return frames
        
        # Extract frames evenly distributed across video
        frame_interval = max(1, total_frames // max_frames)
        
        frame_count = 0
        extracted_count = 0
        
        while extracted_count < max_frames:
            ret, frame = cap.read()
            
            if not ret:
                break
            
            # Extract frame at intervals
            if frame_count % frame_interval == 0:
                # Convert BGR to RGB (OpenCV uses BGR, face_recognition uses RGB)
                rgb_frame = cv2.cvtColor(frame, cv2.COLOR_BGR2RGB)
                frames.append(rgb_frame)
                extracted_count += 1
            
            frame_count += 1
        
        cap.release()
        return frames
        
    except Exception as e:
        print(f"Error extracting frames from video: {e}")
        return frames


def detect_face_in_frames(frames):
    """
    Detect and extract face encoding from video frames
    
    Args:
        frames: List of frame arrays from video
        
    Returns:
        best_encoding: Best face encoding found across all frames, or None
        confidence: Number of frames where face was detected (0 to len(frames))
    """
    all_encodings = []
    detection_count = 0
    
    for frame in frames:
        try:
            # Find face locations in frame
            face_locations = face_recognition.face_locations(frame)
            
            if len(face_locations) > 0:
                # Extract face encoding
                encodings = face_recognition.face_encodings(frame, face_locations)
                
                if len(encodings) > 0:
                    all_encodings.append(encodings[0])
                    detection_count += 1
                    
        except Exception as e:
            print(f"Error detecting face in frame: {e}")
            continue
    
    if len(all_encodings) == 0:
        return None, 0
    
    # Calculate average encoding from all detected faces
    # This gives more robust matching
    avg_encoding = np.mean(all_encodings, axis=0)
    
    return avg_encoding.tolist(), detection_count


def compare_faces(known_encoding, unknown_encoding):
    """
    Compare two face encodings and calculate similarity
    
    Args:
        known_encoding: Face encoding from registered image (list)
        unknown_encoding: Face encoding from video (list)
        
    Returns:
        distance: Euclidean distance (lower = more similar)
        similarity: Similarity percentage (0-100%)
    """
    try:
        # Convert lists to numpy arrays
        known = np.array(known_encoding)
        unknown = np.array(unknown_encoding)
        
        # Calculate Euclidean distance between encodings
        distance = face_recognition.face_distance([known], unknown)[0]
        
        # Convert distance to similarity percentage
        # face_recognition uses distance: 0.0 = identical, 1.0 = very different
        # We convert: similarity = (1 - distance) * 100
        similarity = (1 - distance) * 100
        
        return float(distance), float(similarity)
        
    except Exception as e:
        print(f"Error comparing faces: {e}")
        return 1.0, 0.0


# ============================================
# API ENDPOINTS
# ============================================

@app.route('/health', methods=['GET'])
def health_check():
    """
    Health check endpoint to verify service is running
    Returns: JSON with status
    """
    return jsonify({
        'status': 'healthy',
        'service': 'Face Verification Microservice',
        'timestamp': datetime.now().isoformat()
    })


@app.route('/register-face', methods=['POST'])
def register_face():
    """
    Register face encoding from uploaded image during user registration
    
    Expected POST data:
    - user_id: Integer user ID from database
    - image_path: Path to uploaded image file
    
    Returns:
    - success: Boolean
    - message: Status message
    - encoding_stored: Boolean
    """
    try:
        # Get POST data
        data = request.get_json()
        
        if not data:
            return jsonify({
                'success': False,
                'message': 'No data received',
                'encoding_stored': False
            }), 400
        
        user_id = data.get('user_id')
        image_path = data.get('image_path')
        
        # Validate inputs
        if not user_id or not image_path:
            return jsonify({
                'success': False,
                'message': 'user_id and image_path are required',
                'encoding_stored': False
            }), 400
        
        # Check if image file exists
        if not os.path.exists(image_path):
            return jsonify({
                'success': False,
                'message': 'Image file not found',
                'encoding_stored': False
            }), 404
        
        # Extract face encoding from image
        face_encoding = encode_face_from_image(image_path)
        
        if face_encoding is None:
            return jsonify({
                'success': False,
                'message': 'No face detected in image. Please upload a clear face photo.',
                'encoding_stored': False
            }), 400
        
        # Store encoding in database
        connection = get_db_connection()
        if not connection:
            return jsonify({
                'success': False,
                'message': 'Database connection failed',
                'encoding_stored': False
            }), 500
        
        try:
            cursor = connection.cursor()
            
            # Convert encoding to JSON string for storage
            encoding_json = json.dumps(face_encoding)
            
            # Check if user already has encoding (update if exists)
            check_query = "SELECT id FROM face_encodings WHERE user_id = %s"
            cursor.execute(check_query, (user_id,))
            existing = cursor.fetchone()
            
            if existing:
                # Update existing encoding
                update_query = """
                    UPDATE face_encodings 
                    SET encoding = %s, updated_at = NOW() 
                    WHERE user_id = %s
                """
                cursor.execute(update_query, (encoding_json, user_id))
            else:
                # Insert new encoding
                insert_query = """
                    INSERT INTO face_encodings (user_id, encoding, created_at, updated_at)
                    VALUES (%s, %s, NOW(), NOW())
                """
                cursor.execute(insert_query, (user_id, encoding_json))
            
            connection.commit()
            cursor.close()
            connection.close()
            
            return jsonify({
                'success': True,
                'message': 'Face encoding stored successfully',
                'encoding_stored': True,
                'user_id': user_id
            }), 200
            
        except Error as e:
            connection.rollback()
            connection.close()
            return jsonify({
                'success': False,
                'message': f'Database error: {str(e)}',
                'encoding_stored': False
            }), 500
        
    except Exception as e:
        return jsonify({
            'success': False,
            'message': f'Server error: {str(e)}',
            'encoding_stored': False
        }), 500


@app.route('/verify-face', methods=['POST'])
def verify_face():
    """
    Verify face in voting video against registered face encoding
    
    Expected POST data:
    - user_id: Integer user ID
    - video_path: Path to uploaded video file
    
    Returns:
    - verified: Boolean (True if face matches, False otherwise)
    - confidence: Similarity percentage (0-100%)
    - distance: Face distance (lower = more similar)
    - message: Status message
    - frames_analyzed: Number of frames processed
    - frames_with_face: Number of frames where face was detected
    """
    try:
        # Get POST data
        data = request.get_json()
        
        if not data:
            return jsonify({
                'verified': False,
                'confidence': 0.0,
                'distance': 1.0,
                'message': 'No data received',
                'frames_analyzed': 0,
                'frames_with_face': 0
            }), 400
        
        user_id = data.get('user_id')
        video_path = data.get('video_path')
        
        # Validate inputs
        if not user_id or not video_path:
            return jsonify({
                'verified': False,
                'confidence': 0.0,
                'distance': 1.0,
                'message': 'user_id and video_path are required',
                'frames_analyzed': 0,
                'frames_with_face': 0
            }), 400
        
        # Check if video file exists
        if not os.path.exists(video_path):
            return jsonify({
                'verified': False,
                'confidence': 0.0,
                'distance': 1.0,
                'message': 'Video file not found',
                'frames_analyzed': 0,
                'frames_with_face': 0
            }), 404
        
        # Get registered face encoding from database
        connection = get_db_connection()
        if not connection:
            return jsonify({
                'verified': False,
                'confidence': 0.0,
                'distance': 1.0,
                'message': 'Database connection failed',
                'frames_analyzed': 0,
                'frames_with_face': 0
            }), 500
        
        try:
            cursor = connection.cursor()
            query = "SELECT encoding FROM face_encodings WHERE user_id = %s"
            cursor.execute(query, (user_id,))
            result = cursor.fetchone()
            cursor.close()
            connection.close()
            
            if not result:
                return jsonify({
                    'verified': False,
                    'confidence': 0.0,
                    'distance': 1.0,
                    'message': 'No registered face encoding found for this user',
                    'frames_analyzed': 0,
                    'frames_with_face': 0
                }), 404
            
            # Decode stored encoding from JSON
            known_encoding = json.loads(result[0])
            
        except Error as e:
            connection.close()
            return jsonify({
                'verified': False,
                'confidence': 0.0,
                'distance': 1.0,
                'message': f'Database error: {str(e)}',
                'frames_analyzed': 0,
                'frames_with_face': 0
            }), 500
        
        # Extract frames from video
        frames = extract_frames_from_video(video_path, max_frames=10)
        
        if len(frames) == 0:
            return jsonify({
                'verified': False,
                'confidence': 0.0,
                'distance': 1.0,
                'message': 'Could not extract frames from video',
                'frames_analyzed': 0,
                'frames_with_face': 0
            }), 400
        
        # Detect face in video frames
        unknown_encoding, frames_with_face = detect_face_in_frames(frames)
        
        if unknown_encoding is None:
            return jsonify({
                'verified': False,
                'confidence': 0.0,
                'distance': 1.0,
                'message': 'No face detected in video. Please ensure your face is clearly visible.',
                'frames_analyzed': len(frames),
                'frames_with_face': 0
            }), 400
        
        # Compare faces
        distance, similarity = compare_faces(known_encoding, unknown_encoding)
        
        # Determine if verified (based on threshold)
        verified = distance <= FACE_MATCH_THRESHOLD
        
        # Prepare response message
        if verified:
            message = f'Face verified successfully! Similarity: {similarity:.2f}%'
        else:
            message = f'Face verification failed. Similarity: {similarity:.2f}% (Required: {(1-FACE_MATCH_THRESHOLD)*100:.1f}%)'
        
        return jsonify({
            'verified': verified,
            'confidence': round(similarity, 2),
            'distance': round(distance, 4),
            'message': message,
            'frames_analyzed': len(frames),
            'frames_with_face': frames_with_face,
            'threshold': FACE_MATCH_THRESHOLD
        }), 200
        
    except Exception as e:
        return jsonify({
            'verified': False,
            'confidence': 0.0,
            'distance': 1.0,
            'message': f'Server error: {str(e)}',
            'frames_analyzed': 0,
            'frames_with_face': 0
        }), 500


@app.route('/verify-face-frame', methods=['POST'])
def verify_face_frame():
    """
    Real-time face verification from a single frame (base64 image)
    Used for live confidence display during video recording
    
    Expected POST data:
    - user_id: Integer user ID
    - image_base64: Base64-encoded image data (data:image/jpeg;base64,... or just base64 string)
    
    Returns:
    - verified: Boolean (True if face matches, False otherwise)
    - confidence: Similarity percentage (0-100%)
    - distance: Face distance (lower = more similar)
    - message: Status message
    - face_detected: Boolean (True if face was detected in frame)
    """
    try:
        # Get POST data
        data = request.get_json()
        
        if not data:
            return jsonify({
                'verified': False,
                'confidence': 0.0,
                'distance': 1.0,
                'message': 'No data received',
                'face_detected': False
            }), 400
        
        user_id = data.get('user_id')
        image_base64 = data.get('image_base64')
        
        # Validate inputs
        if not user_id or not image_base64:
            return jsonify({
                'verified': False,
                'confidence': 0.0,
                'distance': 1.0,
                'message': 'user_id and image_base64 are required',
                'face_detected': False
            }), 400
        
        # Decode base64 image
        try:
            # Remove data URL prefix if present
            if ',' in image_base64:
                image_base64 = image_base64.split(',')[1]
            
            # Decode base64 to bytes
            image_bytes = base64.b64decode(image_base64)
            
            # Convert bytes to numpy array
            nparr = np.frombuffer(image_bytes, np.uint8)
            
            # Decode image using OpenCV
            image = cv2.imdecode(nparr, cv2.IMREAD_COLOR)
            
            if image is None:
                return jsonify({
                    'verified': False,
                    'confidence': 0.0,
                    'distance': 1.0,
                    'message': 'Invalid image data',
                    'face_detected': False
                }), 400
            
            # Convert BGR to RGB (OpenCV uses BGR, face_recognition uses RGB)
            rgb_image = cv2.cvtColor(image, cv2.COLOR_BGR2RGB)
            
        except Exception as e:
            return jsonify({
                'verified': False,
                'confidence': 0.0,
                'distance': 1.0,
                'message': f'Error decoding image: {str(e)}',
                'face_detected': False
            }), 400
        
        # Get registered face encoding from database
        connection = get_db_connection()
        if not connection:
            return jsonify({
                'verified': False,
                'confidence': 0.0,
                'distance': 1.0,
                'message': 'Database connection failed',
                'face_detected': False
            }), 500
        
        try:
            cursor = connection.cursor()
            query = "SELECT encoding FROM face_encodings WHERE user_id = %s"
            cursor.execute(query, (user_id,))
            result = cursor.fetchone()
            cursor.close()
            connection.close()
            
            if not result:
                return jsonify({
                    'verified': False,
                    'confidence': 0.0,
                    'distance': 1.0,
                    'message': 'No registered face encoding found for this user',
                    'face_detected': False
                }), 404
            
            # Decode stored encoding from JSON
            known_encoding = json.loads(result[0])
            
        except Error as e:
            connection.close()
            return jsonify({
                'verified': False,
                'confidence': 0.0,
                'distance': 1.0,
                'message': f'Database error: {str(e)}',
                'face_detected': False
            }), 500
        
        # Detect face in the frame
        try:
            face_locations = face_recognition.face_locations(rgb_image)
            
            if len(face_locations) == 0:
                return jsonify({
                    'verified': False,
                    'confidence': 0.0,
                    'distance': 1.0,
                    'message': 'No face detected in frame',
                    'face_detected': False
                }), 200
            
            # Extract face encoding
            face_encodings = face_recognition.face_encodings(rgb_image, face_locations)
            
            if len(face_encodings) == 0:
                return jsonify({
                    'verified': False,
                    'confidence': 0.0,
                    'distance': 1.0,
                    'message': 'Could not extract face encoding',
                    'face_detected': False
                }), 200
            
            unknown_encoding = face_encodings[0]
            
        except Exception as e:
            return jsonify({
                'verified': False,
                'confidence': 0.0,
                'distance': 1.0,
                'message': f'Error detecting face: {str(e)}',
                'face_detected': False
            }), 500
        
        # Compare faces
        distance, similarity = compare_faces(known_encoding, unknown_encoding.tolist())
        
        # Determine if verified (based on threshold)
        verified = distance <= FACE_MATCH_THRESHOLD
        
        # Prepare response message
        if verified:
            message = f'Face verified! Similarity: {similarity:.2f}%'
        else:
            message = f'Face not matching. Similarity: {similarity:.2f}% (Required: {(1-FACE_MATCH_THRESHOLD)*100:.1f}%)'
        
        return jsonify({
            'verified': verified,
            'confidence': round(similarity, 2),
            'distance': round(distance, 4),
            'message': message,
            'face_detected': True
        }), 200
        
    except Exception as e:
        return jsonify({
            'verified': False,
            'confidence': 0.0,
            'distance': 1.0,
            'message': f'Server error: {str(e)}',
            'face_detected': False
        }), 500


# ============================================
# MAIN ENTRY POINT
# ============================================

if __name__ == '__main__':
    print("=" * 50)
    print("FACE VERIFICATION MICROSERVICE")
    print("=" * 50)
    print(f"Face Match Threshold: {FACE_MATCH_THRESHOLD} ({(1-FACE_MATCH_THRESHOLD)*100:.1f}% similarity required)")
    print("Starting server on http://localhost:5000")
    print("=" * 50)
    
    # Run Flask app
    app.run(host='0.0.0.0', port=5000, debug=True)

