from pathlib import Path
import os
from dotenv import load_dotenv
import uvicorn

load_dotenv(Path(__file__).with_name('.env'))

if __name__ == '__main__':
    uvicorn.run('main:app', host=os.getenv('UVICORN_HOST', '127.0.0.1'),
                port=int(os.getenv('UVICORN_PORT', '8002')))