<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Translations</title>
</head>
<body>
    <h1>Debug Translations Scope</h1>
    <button onclick="testFunction()">Test Function</button>
    <div id="result"></div>

    <script>
    console.log('=== SCRIPT START ===');
    
    // Define translations globally
    const translations = {
        'en': { 'test': 'Test in English' },
        'zh': { 'test': '測試用中文' }
    };
    
    console.log('Translations defined:', translations);
    
    // Test function that uses translations
    function testFunction() {
        console.log('=== TEST FUNCTION CALLED ===');
        console.log('Translations available:', translations);
        console.log('Current lang:', currentLang);
        console.log('Translation result:', translations[currentLang]['test']);
        
        document.getElementById('result').innerHTML = `
            <p>Translations: ${JSON.stringify(translations)}</p>
            <p>Current lang: ${currentLang}</p>
            <p>Test translation: ${translations[currentLang]['test']}</p>
        `;
    }
    
    // Global variable
    let currentLang = 'en';
    
    console.log('=== SCRIPT END ===');
    
    // Test immediate access
    console.log('Immediate access test:', translations);
    </script>
</body>
</html>
