// Jaguar Workspace — Multi-Provider AI Engine
// Supports Google Gemini, OpenRouter Free Tier, GroqCloud, Mistral AI, Nvidia NIM, Ollama & LM Studio

export interface JaguarAiQueryOptions {
  prompt: string;
  modelId: string;
  apiKey?: string;
  activeFileName?: string;
  activeFileContent?: string;
}

export async function sendJaguarAiQuery(options: JaguarAiQueryOptions): Promise<string> {
  const { prompt, modelId, apiKey, activeFileName, activeFileContent } = options;

  const contextPrefix = activeFileContent && activeFileName
    ? `[Active File: ${activeFileName}]\n\`\`\`\n${activeFileContent.slice(0, 3000)}\n\`\`\`\n\n`
    : '';

  const fullPrompt = `${contextPrefix}User Request: ${prompt}`;

  // 1. Google Gemini 1.5 Flash / Pro
  if (modelId.startsWith('gemini-')) {
    if (!apiKey) {
      return "⚠️ Gemini API key is missing. Enter your key in the API Key settings above.";
    }
    try {
      const endpoint = `https://generativelanguage.googleapis.com/v1beta/models/${modelId}:generateContent?key=${encodeURIComponent(apiKey)}`;
      const response = await fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ contents: [{ parts: [{ text: fullPrompt }] }] })
      });

      if (!response.ok) {
        const err = await response.json().catch(() => ({}));
        return `⚠️ Gemini API Error (${response.status}): ${err?.error?.message || response.statusText}`;
      }

      const data = await response.json();
      return data?.candidates?.[0]?.content?.parts?.[0]?.text || "Empty response from Gemini.";
    } catch (e) {
      return `⚠️ Gemini connection error: ${String(e)}`;
    }
  }

  // 2. OpenRouter 25+ Free Models (:free suffix)
  if (modelId.startsWith('openrouter-')) {
    if (!apiKey) {
      return "⚠️ OpenRouter API Key missing. Enter your key in the API Key settings above (Get key at openrouter.ai).";
    }
    const openRouterModel = modelId.replace('openrouter-', '');
    try {
      const response = await fetch('https://openrouter.ai/api/v1/chat/completions', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${apiKey}`,
          'HTTP-Referer': 'https://beyondimagination.co.technology/jaguar-workspace/',
          'X-Title': 'Jaguar Workspace',
        },
        body: JSON.stringify({
          model: openRouterModel,
          messages: [{ role: 'user', content: fullPrompt }],
        })
      });

      if (!response.ok) {
        const err = await response.json().catch(() => ({}));
        return `⚠️ OpenRouter Error (${response.status}): ${err?.error?.message || response.statusText}`;
      }

      const data = await response.json();
      return data?.choices?.[0]?.message?.content || "Empty response from OpenRouter.";
    } catch (e) {
      return `⚠️ OpenRouter connection error: ${String(e)}`;
    }
  }

  // 3. GroqCloud Ultra-Fast Inference
  if (modelId.startsWith('groq-')) {
    if (!apiKey) {
      return "⚠️ GroqCloud API Key missing. Get a free API key at console.groq.com.";
    }
    const groqModel = modelId.replace('groq-', '');
    try {
      const response = await fetch('https://api.groq.com/openai/v1/chat/completions', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${apiKey}`
        },
        body: JSON.stringify({
          model: groqModel,
          messages: [{ role: 'user', content: fullPrompt }],
        })
      });

      if (!response.ok) {
        const err = await response.json().catch(() => ({}));
        return `⚠️ GroqCloud Error (${response.status}): ${err?.error?.message || response.statusText}`;
      }

      const data = await response.json();
      return data?.choices?.[0]?.message?.content || "Empty response from GroqCloud.";
    } catch (e) {
      return `⚠️ GroqCloud connection error: ${String(e)}`;
    }
  }

  // 4. Mistral AI Free Tier
  if (modelId.startsWith('mistral-')) {
    if (!apiKey) {
      return "⚠️ Mistral API Key missing. Get a free key at console.mistral.ai.";
    }
    const mistralModel = modelId.replace('mistral-', '');
    try {
      const response = await fetch('https://api.mistral.ai/v1/chat/completions', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${apiKey}`
        },
        body: JSON.stringify({
          model: mistralModel,
          messages: [{ role: 'user', content: fullPrompt }],
        })
      });

      if (!response.ok) {
        return `⚠️ Mistral API Error (${response.status}): ${response.statusText}`;
      }

      const data = await response.json();
      return data?.choices?.[0]?.message?.content || "Empty response from Mistral AI.";
    } catch (e) {
      return `⚠️ Mistral connection error: ${String(e)}`;
    }
  }

  // 5. Nvidia NIM Accelerated Models
  if (modelId.startsWith('nvidia-')) {
    if (!apiKey) {
      return "⚠️ Nvidia NIM API Key missing. Get free trial key at build.nvidia.com.";
    }
    const nvidiaModel = modelId.replace('nvidia-', '');
    try {
      const response = await fetch('https://integrate.api.nvidia.com/v1/chat/completions', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${apiKey}`
        },
        body: JSON.stringify({
          model: nvidiaModel,
          messages: [{ role: 'user', content: fullPrompt }],
        })
      });

      if (!response.ok) {
        return `⚠️ Nvidia NIM Error (${response.status}): ${response.statusText}`;
      }

      const data = await response.json();
      return data?.choices?.[0]?.message?.content || "Empty response from Nvidia NIM.";
    } catch (e) {
      return `⚠️ Nvidia NIM connection error: ${String(e)}`;
    }
  }

  // 6. Local Ollama Server
  if (modelId.startsWith('ollama-')) {
    const ollamaModel = modelId.replace('ollama-', '');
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
        return `⚠️ Ollama server status ${response.status}. Ensure Ollama is running locally with 'ollama run ${ollamaModel}'.`;
      }

      const data = await response.json();
      return data?.response || "Empty response from local Ollama.";
    } catch (e) {
      return `⚡ Local Ollama server not detected at http://localhost:11434.\nRun 'ollama run ${ollamaModel}' in terminal, or switch to OpenRouter / Gemini above.`;
    }
  }

  // 7. LM Studio Local Server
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
        return `⚠️ LM Studio returned status ${response.status}. Ensure server is active at http://localhost:1234.`;
      }

      const data = await response.json();
      return data?.choices?.[0]?.message?.content || "Empty response from LM Studio.";
    } catch (e) {
      return "⚡ LM Studio server not detected at http://localhost:1234.";
    }
  }

  // Fallback Simulation
  return `[Jaguar Runtime Engine (${modelId})]\n\nAnalysis for query:\n"${prompt}"\n\nResponse complete.`;
}
