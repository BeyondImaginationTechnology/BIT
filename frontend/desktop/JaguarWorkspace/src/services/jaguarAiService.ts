// Jaguar Workspace — AI Model Provider Service (Gemini, Llama 3.1, Ollama, LM Studio)

export interface JaguarAiQueryOptions {
  prompt: string;
  modelId: string;
  geminiApiKey?: string;
  activeFileName?: string;
  activeFileContent?: string;
}

export async function sendJaguarAiQuery(options: JaguarAiQueryOptions): Promise<string> {
  const { prompt, modelId, geminiApiKey, activeFileName, activeFileContent } = options;

  const contextPrefix = activeFileContent && activeFileName
    ? `[Active File: ${activeFileName}]\n\`\`\`\n${activeFileContent.slice(0, 3000)}\n\`\`\`\n\n`
    : '';

  const fullPrompt = `${contextPrefix}User Request: ${prompt}`;

  // 1. Google Gemini 1.5 Integration
  if (modelId === 'gemini-1.5-flash' || modelId === 'gemini-1.5-pro') {
    if (!geminiApiKey) {
      return "⚠️ Gemini API key is missing. Please enter your Gemini API key in the Model Settings panel above.";
    }
    try {
      const endpoint = `https://generativelanguage.googleapis.com/v1beta/models/${modelId}:generateContent?key=${encodeURIComponent(geminiApiKey)}`;
      const response = await fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          contents: [{ parts: [{ text: fullPrompt }] }]
        })
      });

      if (!response.ok) {
        const errorData = await response.json().catch(() => ({}));
        return `⚠️ Gemini API Error (${response.status}): ${errorData?.error?.message || response.statusText}`;
      }

      const data = await response.json();
      const text = data?.candidates?.[0]?.content?.parts?.[0]?.text;
      return text || "Received empty response from Gemini.";
    } catch (e) {
      return `⚠️ Gemini connection error: ${String(e)}`;
    }
  }

  // 2. Llama 3.1 Local (Ollama)
  if (modelId === 'llama-3.1-local' || modelId === 'gemma-2-local') {
    const ollamaModel = modelId === 'llama-3.1-local' ? 'llama3.1' : 'gemma2';
    try {
      const response = await fetch('http://localhost:11434/api/generate', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          model: ollamaModel,
          prompt: fullPrompt,
          stream: false
        })
      });

      if (!response.ok) {
        return `⚠️ Local Ollama server returned status ${response.status}. Ensure Ollama is running at http://localhost:11434 with model '${ollamaModel}'.`;
      }

      const data = await response.json();
      return data?.response || "Received empty response from local Ollama.";
    } catch (e) {
      return `⚡ Ollama server not detected at http://localhost:11434.\nRun 'ollama run ${ollamaModel}' in your terminal, or switch to Gemini Flash above.`;
    }
  }

  // 3. LM Studio Local Bridge
  if (modelId === 'lm-studio-local') {
    try {
      const response = await fetch('http://localhost:1234/v1/chat/completions', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          messages: [{ role: 'user', content: fullPrompt }],
          temperature: 0.7,
        })
      });

      if (!response.ok) {
        return `⚠️ LM Studio returned status ${response.status}. Ensure LM Studio local server is active at http://localhost:1234.`;
      }

      const data = await response.json();
      return data?.choices?.[0]?.message?.content || "Received empty response from LM Studio.";
    } catch (e) {
      return "⚡ LM Studio server not detected at http://localhost:1234. Start the local server in LM Studio or switch to Google Gemini.";
    }
  }

  // 4. Default Mock Provider Fallback
  return `[Jaguar Runtime Engine (${modelId})]\n\nAnalysis for request:\n"${prompt}"\n\nSuggested Refactoring:\n- Validate input types\n- Add exception handling\n- Optimize loop iterations`;
}
