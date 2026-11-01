import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const videoPath = path.resolve(__dirname, 'out', 'celestial-rose.mp4');

const clientId = process.env.YOUTUBE_CLIENT_ID?.trim();
const clientSecret = process.env.YOUTUBE_CLIENT_SECRET?.trim();
const refreshToken = process.env.YOUTUBE_REFRESH_TOKEN?.trim();

console.log('--- YouTube Uploader for Celestial Rose ---');
console.log('Video path:', videoPath);

if (!clientId || !clientSecret || !refreshToken) {
  console.log('STATUS: Credentials not configured in current environment.');
  console.log('Required env vars: YOUTUBE_CLIENT_ID, YOUTUBE_CLIENT_SECRET, YOUTUBE_REFRESH_TOKEN');
  console.log('Video is ready for manual upload to YouTube Studio: https://studio.youtube.com/');
  process.exit(0);
}

async function upload() {
  console.log('Refreshing OAuth access token...');
  const tokenParams = new URLSearchParams({
    client_id: clientId,
    client_secret: clientSecret,
    refresh_token: refreshToken,
    grant_type: 'refresh_token',
  });

  const tokenRes = await fetch('https://oauth2.googleapis.com/token', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: tokenParams.toString(),
  });
  const tokenData = await tokenRes.json();
  const accessToken = tokenData.access_token;
  if (!accessToken) throw new Error('Failed to refresh YouTube access token: ' + JSON.stringify(tokenData));

  console.log('Initiating resumable YouTube upload...');
  const fileSize = fs.statSync(videoPath).size;
  const metadata = {
    snippet: {
      title: 'Celestial Rose — Divine Realism Tattoo Stencil | Beyond Tattoo',
      description: 'Celestial Rose — Divine Realism Tattoo Stencil\nA celestial rose with ornamental geometry, leaves, stars and transfer-ready linework.\n\n🎨 Collection: Divine Realism\n📐 Suggested Placement: Upper arm, thigh or calf\n🔗 Download Stencil & Transfer Pack: https://beyondimagination.co.technology/beyond-tattoo/stencils.php\n\n#BeyondTattoo #TattooStencil #DivineRealism #TattooArt #Remotion',
      tags: ['tattoo', 'stencil', 'divine realism', 'celestial rose', 'remotion'],
      categoryId: '26',
    },
    status: {
      privacyStatus: 'public',
      selfDeclaredMadeForKids: false,
    },
  };

  const initRes = await fetch('https://www.googleapis.com/upload/youtube/v3/videos?uploadType=resumable&part=snippet,status', {
    method: 'POST',
    headers: {
      'Authorization': `Bearer ${accessToken}`,
      'Content-Type': 'application/json; charset=UTF-8',
      'X-Upload-Content-Length': String(fileSize),
      'X-Upload-Content-Type': 'video/mp4',
    },
    body: JSON.stringify(metadata),
  });

  const uploadUri = initRes.headers.get('location');
  if (!uploadUri) throw new Error('No upload location header received from YouTube API');

  console.log(`Uploading ${fileSize} bytes to YouTube...`);
  const videoBuffer = fs.readFileSync(videoPath);
  const uploadRes = await fetch(uploadUri, {
    method: 'PUT',
    headers: { 'Content-Type': 'video/mp4' },
    body: videoBuffer,
  });

  const result = await uploadRes.json();
  const videoId = result.id;
  const ytUrl = `https://www.youtube.com/watch?v=${videoId}`;
  console.log('SUCCESS! Video published to YouTube:', ytUrl);
  
  // Link in metadata
  const metaPath = path.resolve(__dirname, '../../../frontend/web/beyond-tattoo/assets/stencils/divine-realism/01-celestial-rose/metadata.json');
  if (fs.existsSync(metaPath)) {
    const meta = JSON.parse(fs.readFileSync(metaPath, 'utf8').replace(/^\uFEFF/, ''));
    meta.youtube_url = ytUrl;
    meta.youtube_id = videoId;
    fs.writeFileSync(metaPath, JSON.stringify(meta, null, 2), 'utf8');
    console.log('Linked YouTube URL to Celestial Rose metadata.json');
  }
}

upload().catch(err => {
  console.error('Upload error:', err.message);
  process.exit(1);
});
