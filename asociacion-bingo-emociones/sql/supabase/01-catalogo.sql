CREATE TABLE IF NOT EXISTS public.canciones (
    id            integer PRIMARY KEY,
    title         text NOT NULL,
    artist        text NOT NULL,
    audio_path    text NOT NULL
                  CHECK (audio_path ~ '^/audio/[A-Za-z0-9._%~-]+\.(mp3|ogg)$'),
    theme_slug    text NOT NULL CHECK (theme_slug IN
        ('videojuegos', 'cine', 'anime', 'pop', 'electronica', 'clasicos')),
    emotion_slug  text NOT NULL CHECK (emotion_slug IN
        ('tristeza', 'alegria', 'rabia', 'calma', 'melancolia', 'energia',
         'esperanza', 'nostalgia', 'euforia', 'tension', 'ternura', 'sorpresa')),
    active        boolean NOT NULL DEFAULT true
);

-- 1) Activar la seguridad RLS
ALTER TABLE public.canciones ENABLE ROW LEVEL SECURITY;

-- 2) Permitir al rol anon únicamente consultar canciones
REVOKE ALL ON public.canciones FROM anon;
GRANT USAGE ON SCHEMA public TO anon;
GRANT SELECT ON public.canciones TO anon;

-- 3) Mostrar únicamente las canciones activas
DROP POLICY IF EXISTS lectura_activas ON public.canciones;

CREATE POLICY lectura_activas ON public.canciones
    FOR SELECT TO anon
    USING (active = true);
