@echo off
cd /d "%~dp0ui"
call npm install
call npm run build
echo.
echo Build complete! Check ui/dist/ folder.
pause
