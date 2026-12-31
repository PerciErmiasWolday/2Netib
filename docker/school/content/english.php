<?php
// Grade 9 English. Written for 2Netib; how the parts are used is described in ../README.md.
return [
    'code' => 'ENGL9',
    'summary' => 'Reading, writing, listening and speaking, with the grammar that makes a text clear.',
    'objectives' => [
        'Find the main idea of a text and support it with a sentence from the text.',
        'Use the past and present tenses correctly in a story and in a report.',
        'Write a paragraph with one clear idea, and join paragraphs to an essay.',
        'Write a letter that fits the person who receives it.',
        'Give reasons for an opinion and answer the opinion of others politely.',
        'Revise your own text after feedback.',
    ],
    'materials' => 'An exercise book for writing and a small one for new words. A dictionary is helpful; there are six in the library.',
    'weeks' => [
        1 => [
            'name' => 'Reading for the main idea',
            'about' => 'What is this text really about?',
            'lessons' => [
                ['Main idea and details', <<<'T'
                    Every good paragraph has one **main idea**. The other sentences support it with details: examples, reasons or numbers.

                    > Every morning Almaz walks four kilometres to the well. She carries twenty litres of water home on her back. When she arrives at school, the first lesson is often over. For Almaz, water costs time that she needs for learning.

                    What is it about? Not "a girl", and not "a well". The main idea stands in the last sentence: fetching water takes time away from learning. The four kilometres and the twenty litres are details.

                    # How to find it
                    - Ask: what does the writer want me to remember?
                    - Look at the first and at the last sentence.
                    - Test it: do all the other sentences support your answer?
                    T],
                ['Guessing words from the context', <<<'T'
                    You need not look up every new word. Often the sentence explains it.

                    > The path was so **steep** that we had to climb it on our hands and knees.

                    Even if you have never seen "steep", you know that it says something about a path that is hard to climb.

                    # Three questions
                    1. What kind of word is it: a noun, a verb, an adjective?
                    2. What do the words around it tell me?
                    3. Do I know a part of the word? "Unforgettable" contains "forget".

                    Write the word, your guess and the sentence into your word book. Look it up afterwards and see how close you were.
                    T],
            ],
            'practice' => ['Main ideas', ['Read a short newspaper article. Write its main idea in one sentence.', 'Write two details that support it.', 'Guess the meaning: "After the long drought the river was only a trickle."', 'Find the parts of the word "disagreement".', 'Write a paragraph of four sentences and underline its main idea.']],
            'link' => ['Cambridge Dictionary', 'https://dictionary.cambridge.org/', 'With examples, and you can listen to the words.'],
            'homework' => ['The main idea', "Read this text and answer the questions.\n\nWhen the rains failed for the second year, the people of the village met under the old fig tree. Some wanted to leave for the town. Then the oldest farmer spoke: \"We have always dug wells alone, and each was too shallow. Let us dig one together.\" It took them eleven weeks. Today forty families drink from that well.", 10, [
                ['What is the main idea?', 3, 'By working together the people solved a problem that nobody could solve alone.', 'found the idea behind the story', [
                    ['The main idea is that the rains failed.', 1, 'this is how the story begins. What do we learn from it? Together they managed what nobody could do alone.'],
                    ['The main idea is a well.', 1, 'a well is the topic. The main idea is a full sentence about it.'],
                ]],
                ['Give one detail that supports it.', 2, 'The well they dug together gives water to forty families.', 'chose a detail that proves the idea', [
                    ['They met under a fig tree.', 0, 'this is a detail, but it does not support the main idea. The forty families do.'],
                ]],
                ['What does "shallow" mean here?', 2, 'not deep', 'guessed the word from its sentence', [
                    ['dirty', 0, 'the wells gave no water because they did not go down far enough: shallow means not deep.'],
                ]],
                ['Would you have stayed or left? Give a reason.', 3, [
                    'I would have stayed, because [[in the town my family would have no land and no work|my grandparents are too old to begin again somewhere else]].',
                    'I would have left, because [[my younger sisters needed water at once and could not wait eleven weeks|nobody knew whether there was any water under the village]].',
                    'I would have stayed and helped with the digging. [[If everybody leaves, nobody can come back.|A well that I dug myself would make me proud all my life.]]',
                    'At first I would have left. After the old farmer had spoken I would have stayed, because [[his idea was new and cost only our strength|he had lived there longest and knew the land]].',
                ], 'gave an opinion together with a reason', [
                    ['I would have stayed.', 1, 'this is an opinion. The reason is missing: begin with because.'],
                    ['I would stayed because we has land.', 2, 'your reason is good. Correct the verbs: "would have stayed" and "we have".'],
                ]],
            ], 'Ask an older person for a story about helping each other, and write down its main idea.'],
        ],
        2 => [
            'name' => 'Telling what happened: past tenses',
            'about' => 'Simple past and past continuous in a story.',
            'lessons' => [
                ['Simple past and past continuous', <<<'T'
                    We use the **simple past** for finished actions. The **past continuous** (was/were + -ing) shows what was going on at that time.

                    > While I **was walking** home, it **began** to rain.

                    The long action is the background, the short one interrupts it.

                    # Useful words
                    - **while** usually goes with the past continuous: while she was cooking
                    - **when** usually goes with the simple past: when the lights went out

                    # Irregular verbs
                    go – went, see – saw, bring – brought, teach – taught, catch – caught. Learn five each day; there are about a hundred that you will really need.
                    T],
                ['Putting a story in order', <<<'T'
                    A story needs a clear order. Words like these lead the reader: **first, then, after that, suddenly, meanwhile, finally**.

                    # What happened earlier?
                    If one thing happened before another in the past, use the **past perfect** (had + participle).

                    > When we arrived at the station, the bus **had left**.

                    First the bus left, then we arrived. Compare: "When we arrived, the bus left." Here both happened at the same moment, and perhaps we saw it go.

                    Do not begin every sentence with "then". Mix the words, and leave out what is not important.
                    T],
            ],
            'practice' => ['Past tenses', ['Complete: While they (play), the ball (break) a window.', 'Write the past of: buy, think, write, run, know.', 'Correct: "Yesterday I go to the market and buyed bread."', 'Join with the past perfect: The film started. Then we arrived.', 'Tell in five sentences what you did last Saturday.']],
            'homework' => ['Past tenses', 'Write whole sentences.', 10, [
                ['Complete: While my mother (cook), the lights (go) out.', 2, 'While my mother was cooking, the lights went out.', 'saw which action is the background', [
                    ['While my mother cooked, the lights were going out.', 1, 'it is the other way round: cooking is the long action, the lights went out in a moment.'],
                ]],
                ['Correct: "Yesterday we goed to Lalibela and seen the churches."', 3, 'Yesterday we went to Lalibela and saw the churches.', 'corrected both irregular verbs', [
                    ['Yesterday we went to Lalibela and seen the churches.', 2, '"went" is right. "Seen" needs have or had; the simple past is "saw".'],
                ]],
                ['Use the past perfect: The lesson began. Then Sara came.', 2, 'When Sara came, the lesson had begun.', 'showed what happened first', [
                    ['When Sara had come, the lesson began.', 0, 'this changes the order. The lesson began first, so it takes "had begun".'],
                ]],
                ['Write two sentences about something that surprised you.', 3, [
                    'I was sitting in the library when a small bird flew in. It landed on [[the dictionary|my exercise book|the teacher\'s chair]] and looked at me.',
                    'While we were waiting for the bus, [[an old man|a girl in a red dress|a policeman]] began to sing. Soon the whole queue was singing with him.',
                    'I was cleaning my [[grandmother\'s|aunt\'s|uncle\'s]] cupboard when I found a letter with my own name on it. She had written it on the day I was born.',
                    'My brother was telling a sad story when our goat [[walked into the room|ate his exercise book|pulled the cloth off the table]]. We laughed so much that he never finished it.',
                    'While I was running to school, somebody called my name. It was my teacher from [[Grade 2|Grade 3|my first school]], and she still remembered where I used to sit.',
                ], 'used a long and a short action together', [
                    ['I was surprise when my brother come back from the army.', 1, 'a good idea for a story. Watch the verbs: "I was surprised when my brother came back".'],
                ]],
            ], 'Tell the same event once more, as somebody else who was there would tell it.'],
        ],
        3 => [
            'name' => 'Writing a paragraph',
            'about' => 'One idea, well supported.',
            'lessons' => [
                ['Topic sentence, support, ending', <<<'T'
                    A paragraph is built like a small house.

                    - The **topic sentence** says what it is about.
                    - Three or four sentences **support** it with reasons and examples.
                    - The **last sentence** closes it.

                    > Walking to school is better than taking the bus. It costs nothing, and the money can buy exercise books. It also wakes me up, so I can follow the first lesson. On the way I talk with my friends. For half an hour every morning, I would not change places with anybody on the bus.

                    A sentence such as "My uncle has a red bus" may be true, but it does not belong here.
                    T],
                ['Joining sentences', <<<'T'
                    Short sentences are clear, but ten of them in a row sound like a list. Join some of them.

                    - Adding: **and, also, moreover**
                    - Contrast: **but, although, however**
                    - Reason: **because, since**
                    - Result: **so, therefore**

                    > I was tired. I finished the book. → **Although** I was tired, I finished the book.

                    # Take care
                    Use only one joining word. "Although I was tired, **but** I finished" has one too many.

                    "However" begins a new sentence and is followed by a comma: It was late. However, nobody wanted to go home.
                    T],
            ],
            'practice' => ['Paragraphs', ['Write a topic sentence about your street.', 'Which sentence does not belong: Football is popular. It needs only a ball. My sister likes tea. Everybody can join in.', 'Join with although: It was cold. We swam.', 'Join with because: She was late. The bus broke down.', 'Write a paragraph of six sentences about a person you admire.']],
            'homework' => ['A paragraph about a place', 'Write a paragraph of six to eight sentences about a place that is important to you. Begin with a topic sentence.', 10, [
                ['Topic sentence', 2, [
                    'The place I love most is the small library behind our church.',
                    'The most important place of my childhood does not exist any more: it was [[our old kitchen|my grandfather\'s workshop|the big sycamore by the river]].',
                    'My place is [[the roof of our house|the flat stone above our house|the old wall behind the mill]], although my mother does not like it when I climb up there.',
                    'The bus stop near the [[market|hospital|bridge]] is an important place for me, although it is only a bench under a tin roof.',
                    'I feel strongest on the football field behind our school, even when we lose.',
                ], 'began with a sentence that tells the reader exactly what will come', [
                    ['I will write about a place.', 0, 'this tells us nothing yet. Name the place and say why it matters.'],
                ]],
                ['Supporting sentences', 4, [
                    'It has only two rooms, but in the afternoon the light falls on the long table and it is completely quiet. There I read my first book in English. When my [[sister|mother|uncle]] was in hospital, I went there every day because it helped me to be calm. The librarian never asked me why, but he always kept my chair free.',
                    'Every evening the whole family met there, because it was the only warm place. My grandmother told us stories while the coffee was roasting. When the new road was built, it had to go. I kept one small stone from it, but I have never shown it to anybody.',
                    'From there I can see the whole quarter, and in the evening I hear three different radios. I learn my vocabulary there because nobody calls me to wash the dishes. Once I fell asleep, and when I woke up the stars were so clear that I counted them.',
                    'I wait there every morning, and so do the same six people. We never planned it, but we became friends. When the old teacher among us was ill, we all noticed because her place stayed empty. On her first day back somebody had brought bread for everybody.',
                    'The grass is gone in the middle and one goal has no net, but we do not mind. There I learned to pass the ball because [[Samuel|my cousin|our captain]] refused to play with anyone who did not. When it rains, the field becomes a lake and we play in it all the same.',
                ], 'supported your idea with things we can see and feel', [
                    ['It is very nice and beautiful. I like it very much. It is good for everybody. Many people go there.', 1, 'nice, beautiful and good could describe any place. Tell us what you see, hear or remember there.'],
                    ['It has two rooms and a long table. There I read my first book. My brother plays football. It is quiet.', 3, 'the details are good, but the sentence about your brother does not belong to this idea.'],
                ]],
                ['Closing sentence', 2, [
                    'Other people see an old building, but for me it is a second home.',
                    'The road is useful, and I use it every day. But when I cross that spot, I still smell the coffee.',
                    'Down below I am the youngest of [[five|six|four]], but up there I am nobody\'s little one.',
                    'Buses come and go, but the people on that bench have taught me to look at others.',
                    'A better field would be nice, but I would miss the lake.',
                ], 'closed the paragraph with a thought that stays in the mind', [
                    ['That is all. Thank you.', 0, 'this belongs to a speech. Come back to your main idea in other words.'],
                ]],
                ['Joining the sentences', 2, [
                    'Joining words used: [[but, when, because|because, but, although|when, but, so]]',
                ], 'joined your sentences in different ways', [
                    ['Joining word used: and', 1, 'every sentence is joined with "and". Try because, although or so.'],
                ]],
            ], 'Read your paragraph aloud. Where you run out of breath, a full stop is missing.'],
        ],
        4 => [
            'name' => 'Letters and e-mails',
            'about' => 'Finding the right tone for the person who will read it.',
            'lessons' => [
                ['Formal and informal', <<<'T'
                    You write to a friend and to the head of a school in different ways.

                    # Formal
                    - Begin: Dear Mr Tadesse, / Dear Sir or Madam,
                    - No short forms: I **would** like, not I'd like
                    - Polite requests: **Could you please** send me …?
                    - End: Yours sincerely (you know the name) or Yours faithfully (you do not)

                    # Informal
                    - Begin: Hi Sara, / Dear Yonas,
                    - Short forms are fine: I'm, don't, can't
                    - End: Love, / See you soon, / Best wishes

                    A letter in the wrong tone may be without a single mistake and still make a bad impression.
                    T],
                ['A letter of request', <<<'T'
                    A formal letter has a clear plan. Each paragraph has one task.

                    1. Who you are and why you write.
                    2. The details: what, when, how many.
                    3. What you would like the other person to do.

                    > Dear Ms Bekele,
                    > I am a student of Grade 9 at Selam Secondary School, and I am writing on behalf of our science club.
                    > We would like to visit your water laboratory with fourteen students on a Friday afternoon in January.
                    > Could you please let us know which date would suit you?
                    > Yours sincerely,
                    > Ruth Alemu

                    Say what you want in the first lines. Busy people do not read to the end to find out.
                    T],
            ],
            'practice' => ['Letters', ['Make it formal: "Hey, can you send me the book?"', 'Which ending fits "Dear Sir or Madam"?', 'Write the first paragraph of a letter to the mayor about a broken street lamp.', 'Write a short message to a friend who missed the lesson.', 'Find three informal expressions in: "Hi! Thanks a lot for the stuff, it\'s awesome."']],
            'homework' => ['A formal letter', 'Write to the director of a museum. Ask for a guided tour for your class of 25 students.', 10, [
                ['Beginning and ending', 2, 'Dear Sir or Madam, … Yours faithfully,', 'matched the ending with the beginning', [
                    ['Hello Director, … Bye,', 0, 'this is the tone for a friend. Use Dear Sir or Madam and Yours faithfully.'],
                    ['Dear Sir or Madam, … Yours sincerely,', 1, '"sincerely" is used when you know the name. Here it is "Yours faithfully".'],
                ]],
                ['Reason for writing', 3, 'I am a student of Grade 9 at Selam Secondary School. I am writing to ask whether our class could have a guided tour of your museum.', 'said in the first lines who you are and what you want', [
                    ['How are you? I am fine. We like museums very much and history is interesting.', 1, 'the reader must know at once why you write. Begin with who you are and what you ask for.'],
                ]],
                ['Details', 3, [
                    'We are 25 students and one teacher. A [[Tuesday or Thursday|Monday or Wednesday|Friday]] morning in January would suit us best. We are especially interested in [[the hall about early humans|the old coins and stamps|the musical instruments|the paintings]].',
                    'Our class has 25 students, and [[two teachers|one teacher]] would come with us. We could come on any [[Wednesday|Thursday|Friday]] in January between nine and twelve. We are reading about [[Aksum|Lalibela|the Rift Valley]] and would like to see what the museum has from there.',
                ], 'gave the numbers and dates that the museum needs', [
                    ['We are a big class and we can come any time.', 1, 'the museum needs the number of students and possible days.'],
                ]],
                ['Polite request', 2, 'Could you please let us know which dates are possible and what the tour costs?', 'asked politely and clearly', [
                    ['Tell me the price and answer quickly.', 0, 'this sounds like an order. "Could you please let us know …" gets a friendlier answer.'],
                ]],
            ], 'Write the answer that the museum might send you.'],
        ],
        5 => [
            'name' => 'Describing people and characters',
            'about' => 'Show, do not only tell.',
            'lessons' => [
                ['Show, do not tell', <<<'T'
                    "He was angry" tells the reader what to think. A good writer lets the reader see it.

                    > He put the cup down so hard that the tea jumped out.

                    We understand that he is angry, although the word is not there.

                    # What shows a character?
                    - what the person **does**
                    - what the person **says**, and how
                    - what **others** think of the person
                    - small things: hands, shoes, a way of walking

                    One exact detail is worth more than five adjectives. "She always kept a pencil behind her ear" stays in the mind longer than "she was hard-working, clever and nice".
                    T],
                ['Relative clauses', <<<'T'
                    A relative clause adds information to a noun without a new sentence.

                    - **who** for people: the woman **who** sells coffee at the corner
                    - **which** or **that** for things: the bag **that** my father made
                    - **whose** for possession: a boy **whose** brother is a runner
                    - **where** for places: the house **where** I was born

                    # With or without commas?
                    > My sister who lives in Hawassa is a nurse. (I have several sisters; I mean this one.)
                    > My sister, who lives in Hawassa, is a nurse. (I have one sister; the place is extra information.)

                    Do not repeat the person: "the man who **he** helped me" has one word too many.
                    T],
            ],
            'practice' => ['Characters', ['Show it without the word: She was nervous.', 'Join: This is the teacher. She taught my mother.', 'Correct: "The boy which he won the race is my friend."', 'Describe a person in the bus with one exact detail.', 'Explain the difference the commas make in the example of the sister.']],
            'homework' => ['A person I remember', 'Describe a person you remember well in eight to ten sentences. Show at least one quality without naming it.', 10, [
                ['Showing a quality', 4, [
                    'My grandfather never came home without something in his pockets. Mostly it was a mandarin, and he pretended that he had found it on a tree in front of our door, although no mandarin tree has ever grown in our street.',
                    'Our neighbour opens her door before anybody has knocked. She knows our steps on the stairs, and if one of us comes home late, there is a covered plate in front of our door in the morning. She has never said a word about it.',
                    'My first teacher, [[Weizero Aster|Weizero Tsehay|Ato Lemma]], learned all our names on the first day. A boy in the last row never spoke. For weeks the teacher asked him nothing, but every morning put a new pencil on his desk. One day the boy said thank you, and nobody in the class laughed.',
                    'My uncle drives [[a lorry|a bus|a blue minibus]]. When he passes a person who is walking in the rain, he slows down so that nobody gets wet. Once the drivers behind him became angry. He put his hand out of the window and pointed at the woman with the baby on her back.',
                    'My cousin says that she is not brave. But when the river carried away [[our calf|the neighbour\'s goat|a little boy\'s school bag]], she was in the water before the men had put down their tools. Afterwards she was angry because her dress was wet.',
                ], 'let us see what kind of person this is without using the word', [
                    ['My grandfather was very kind and good and he loved us very much.', 1, 'you tell us that he was kind. What did he do that showed it?'],
                    ['My grandfather was kind. He always brought us fruit in his pockets.', 3, 'the pockets are a lovely detail. Take out "He was kind": the reader will see it.'],
                ]],
                ['An exact detail', 2, [
                    'His hands smelled of leather, because he repaired shoes.',
                    'She wears two watches: one shows our time, and the other the time in the city where her son lives.',
                    'There was always chalk on the left sleeve, never on the right one.',
                    'On his mirror hangs one small shoe, which was mine.',
                    'She counts under her breath when she is thinking, and she never gets further than seven.',
                ], 'found a detail that belongs only to this person', [
                    ['He had two eyes and black hair.', 0, 'this is true of nearly everybody. What had only he?'],
                ]],
                ['A relative clause', 2, [
                    'He was the only person who could whistle with an orange in his mouth.',
                    'She is a woman who asks a question and really waits for the answer.',
                    'That was the teacher who taught me that waiting can be a way of helping.',
                    'He knows every village where the road is bad and every child who waves.',
                    'She is the girl who is chosen last for every game, and who carries everybody\'s bags home.',
                ], 'used the relative clause correctly', [
                    ['He was a man which he liked music.', 0, 'for people we use "who", and "he" is not repeated: a man who liked music.'],
                ]],
                ['Order and ending', 2, [
                    'When I see a mandarin at the market, I still look for the tree.',
                    'Yesterday I came home early. The door opened, and she looked at both her watches.',
                    'I do not remember the first thing I wrote. But I still have the pencil.',
                    'When it rains, I walk at the side of the road and look at how the cars pass. Then I think of him.',
                    'I asked her once why seven. She said: "Then I jump."',
                ], 'came back to the beginning in your last sentence', [
                    ['He died. The end.', 0, 'this is sudden. End with what remains: a habit, a thing, a sentence he used to say.'],
                ]],
            ], 'Rewrite your first two sentences so that the reader wants to know more.'],
        ],
        6 => [
            'name' => 'Reading a story closely',
            'about' => 'Point of view, setting and what stands between the lines.',
            'lessons' => [
                ['Who tells the story?', <<<'T'
                    The writer and the **narrator** are not the same person.

                    - **First person** (I): we know only what this person knows. They may be wrong, or lie.
                    - **Third person** (he, she): the narrator stands outside. Some know the thoughts of everybody, others follow only one person.

                    > I had not touched the money. Why was everybody looking at me?

                    Do we believe this narrator? We cannot know yet, and exactly this makes us read on.

                    # Setting
                    The setting is the place and time, but also the mood. Rain on a tin roof at night prepares us for something else than a market in the morning sun.
                    T],
                ['Reading between the lines', <<<'T'
                    A story does not say everything. To **infer** means to find out what is not said from what is said.

                    > Dawit laid three plates on the table. Then he put one back into the cupboard.

                    Nobody tells us that somebody is missing. We infer it: he was used to three people, and now there are only two.

                    # Give your evidence
                    Say what you think, and then **prove** it with words from the text.

                    > I think that Dawit is sad about somebody who left, because he first laid three plates "and then put one back".

                    Without evidence an answer is only a guess.
                    T],
            ],
            'practice' => ['Close reading', ['Is the narrator in first or third person: "She wondered why the door was open"?', 'What mood does this setting give: an empty station at midnight?', 'What can you infer: "He read the letter twice and folded it very small"?', 'Prove your answer with words from the sentence.', 'Tell the story of the three plates as Dawit would tell it.']],
            'link' => ['Project Gutenberg', 'https://www.gutenberg.org/', 'Thousands of older books in English, free to read.'],
            'homework' => ['Between the lines', "Read this text and answer the questions.\n\nThe new girl sat down in the last row, next to the window. When Mr Haile asked for her name, she said it so quietly that he had to ask again. In the break the others played. She unpacked her bread, looked at it, and packed it again. Only when Liya sat down beside her and said, \"The last row is the best, isn't it?\", did she smile for the first time.", 10, [
                ['Who tells the story: a first-person or a third-person narrator? How do you know?', 2, 'A third-person narrator. The text says "she" and never "I".', 'proved your answer with a word from the text', [
                    ['The new girl tells the story.', 0, 'if she told it, the text would say "I". It says "she", so the narrator is outside.'],
                ]],
                ['How does the girl feel at first? Prove it from the text.', 3, 'She is shy and lonely. She said her name "so quietly that he had to ask again".', 'gave a feeling and the words that prove it', [
                    ['She feels sad.', 1, 'this is possible. Which words in the text show it? Quote them.'],
                    ['She is hungry, because she unpacked her bread.', 0, 'but then she packed it again without eating. She is too nervous to eat.'],
                ]],
                ['Why does Liya say that the last row is the best?', 3, 'She wants the girl to feel welcome without asking her about her fear.', 'understood what Liya means and not only what she says', [
                    ['Because she likes the last row.', 1, 'this is what she says. Why does she say it to the girl at this moment?'],
                ]],
                ['What do we learn about Liya, although the text does not say it?', 2, 'She is attentive and kind: she notices that somebody is alone.', 'inferred her character from what she does', [
                    ['She is a student.', 0, 'this is true but not about her character. She was the only one who noticed the new girl.'],
                ]],
            ], 'Write the scene again from the point of view of the new girl.'],
        ],
        7 => [
            'name' => 'Giving an opinion',
            'about' => 'Reasons, examples and the other side.',
            'lessons' => [
                ['Building an argument', <<<'T'
                    An opinion becomes an **argument** when it has a reason and an example.

                    > Opinion: Our library should stay open until six.
                    > Reason: Many students have no quiet place at home.
                    > Example: In my family five people share two rooms.

                    # Expressions
                    - In my opinion, … / I believe that …
                    - The main reason is that …
                    - For example, … / This is shown by …

                    # Facts and opinions
                    "The library closes at four" is a fact: we can check it. "The library closes too early" is an opinion: it needs reasons. Do not write "everybody knows that". If everybody knew it, you would not have to say it.
                    T],
                ['Answering the other side', <<<'T'
                    Strong writers do not hide what speaks against them. They name it and answer it.

                    > **It is true that** longer hours cost money. **However,** two older students could help the librarian, so the cost would be small.

                    This makes you more believable, because the reader sees that you have thought about it.

                    # Stay polite
                    Argue against the idea, not against the person.

                    - Not: "That is stupid."
                    - Better: "I see it differently, because …"

                    # A plan for the essay
                    1. Introduction: the question and your opinion
                    2. Two paragraphs, each with one reason and an example
                    3. The other side and your answer
                    4. Conclusion: what should happen now?
                    T],
            ],
            'practice' => ['Arguments', ['Fact or opinion: "The river is dirty." "The river is ugly."', 'Give a reason and an example: Students should learn to cook.', 'Name one point against your opinion and answer it with however.', 'Say it politely: "You are wrong."', 'Write a plan for an essay about telephones in school.']],
            'homework' => ['Should homework be given at weekends?', 'Write an essay of 150 to 200 words. Give two reasons with examples, and answer the other side.', 20, [
                ['Introduction with a clear opinion', 4, [
                    'Every Friday the same question comes up in our class: must there be homework at the weekend? In my opinion there should be some, but never more than one hour.',
                    'A week has seven days, and a student should not be a student on all of them. I believe that the weekend should be free of homework.',
                    'Should there be homework at weekends? I think that students themselves should decide when they do it.',
                    'My [[grandmother|neighbour|older brother]] says that a field which is never left alone stops giving. I think the same is true of students, and so I am against homework at weekends.',
                    'Nobody likes homework on a Saturday, and I do not like it either. Nevertheless I am convinced that it is useful.',
                ], 'stated your opinion clearly in the introduction', [
                    ['Homework is given by teachers. There are many kinds of homework.', 1, 'after your introduction I still do not know what you think. State your opinion there.'],
                ]],
                ['Reasons with examples', 8, [
                    "Firstly, a little practice helps us to remember. When I repeat new words on Saturday, I still know them on Tuesday.\nSecondly, some students have time only at the weekend. My cousin sells vegetables after school and does her best work on Sunday morning.",
                    "Firstly, tired people learn badly. After a Sunday with four pieces of homework I fell asleep in the first lesson on Monday.\nSecondly, we learn important things outside school. On Saturdays I help my [[father|uncle|aunt]] in [[his workshop|the shop|the garden]], and there I have learned more about measuring than from any worksheet.",
                    "Firstly, families are different. In my friend's house Sunday is for church and visitors, while in ours it is the quietest day of the week.\nSecondly, planning is something that we must learn. When our biology teacher gave us ten days for a drawing, I planned my time for the first time and did not hurry.",
                    "The first reason is health. Last month half of our class had a cold, and most of them had been sitting indoors all weekend.\nThe second reason is fairness. Some have a desk and electricity, but [[two of my classmates|a girl in my row]] must share one lamp with the whole family.",
                    "The first reason is that there is more time to think. During the week I write the first thing that comes to my mind, but at the weekend I wrote a story in three versions.\nThe second reason is that parents can take part. My [[father|mother]] comes home late on weekdays, and only on Sunday can we look at my mathematics together.",
                ], 'gave two reasons, each with an example from real life', [
                    ["Homework at weekends is bad because it is bad for students. Everybody knows that students must rest.", 3, 'you repeat the opinion instead of giving a reason. What happens to a student who cannot rest? Give an example.'],
                    ["Firstly, a little practice helps us to remember. Secondly, some students have time only at the weekend.", 5, 'both reasons are good, but each needs an example. Tell us about somebody you know.'],
                ]],
                ['The other side', 4, [
                    'It is true that we also need rest and time for our families. However, one hour still leaves the rest of the weekend free.',
                    'It is true that two days without practice are long. However, teachers could give the homework on Wednesday, so that whoever wants to can still use the weekend.',
                    'It is true that some of us would wait until the last evening. However, they learn from it, and one bad evening teaches more than ten warnings.',
                    'It is true that examinations come closer and we need practice. However, forty minutes in the afternoon from Monday to Thursday give more than a long Sunday evening.',
                    'It is true that some teachers give too much. However, that is a reason for less homework and not for none.',
                ], 'answered the other side fairly', [
                    ['Some people think differently but they are wrong.', 1, 'tell us what they think and answer it with a reason. This makes your own opinion stronger.'],
                    ['', 0, 'the other side is missing. Begin a paragraph with "It is true that … However, …".'],
                ]],
                ['Conclusion and language', 4, [
                    'For these reasons I would keep homework at the weekend, but short. Good learning needs both practice and rest.',
                    'Therefore homework should end on Friday. On Monday we would come back with fresh heads and with something to tell.',
                    'So the question is not weekend or no weekend. Give us the work early, tell us the date, and trust us.',
                    'Let us keep the weekend as the time when the field rests. The harvest will show that it was right.',
                    'I would therefore allow one subject for each weekend. Then it would be a pleasure, or at least nearly.',
                ], 'ended with a conclusion that grows out of your reasons', [
                    ['So this is my opinion about the homeworks.', 2, 'say once more what should happen and why. "Homework" has no plural: some homework, a lot of homework.'],
                ]],
            ], 'Exchange essays with a friend who has the other opinion and mark the strongest sentence.'],
        ],
        8 => [
            'name' => 'Speaking and presenting',
            'about' => 'A short talk that people like to listen to.',
            'lessons' => [
                ['Planning a talk', <<<'T'
                    A talk of three minutes has about 350 words. That is not much, so choose **one** message.

                    # The three parts
                    1. **Opening**: a question, a surprising number or a small story. Not: "My topic today is …"
                    2. **Middle**: two or three points, no more.
                    3. **Ending**: come back to the opening and say what the listeners should remember.

                    > "How many litres of water did you use this morning? I used eleven, and I have measured it."

                    Write key words on a small card, not whole sentences. If you read aloud, you look at the paper and not at the people.
                    T],
                ['Voice, eyes and questions', <<<'T'
                    - **Slowly.** Nervous people speak too fast. Breathe out before you begin.
                    - **Pause** after an important sentence. Two seconds feel long to you and good to the listeners.
                    - **Look** at one person for a whole sentence, then at another.
                    - **Practise aloud**, standing, at least three times.

                    # When there are questions
                    - "Could you repeat the question, please?" gives you time.
                    - "I am not sure, but I will find out" is an honest answer and better than an invented one.

                    # Listening
                    A good listener looks at the speaker, asks a question, and names something that was good before saying what could be better.
                    T],
            ],
            'practice' => ['Presenting', ['Write three different openings for a talk about teff.', 'Put a talk about your village into five key words.', 'Read a paragraph aloud and mark where you pause.', 'Practise with a friend: one question after each talk.', 'Write one friendly sentence of feedback.']],
            'homework' => ['Plan of a three-minute talk', 'Choose a topic you know well. Hand in the plan and your key words, not the whole talk.', 10, [
                ['Opening', 3, [
                    'Opening: "How old is the oldest thing in your house?" Then I show my grandmother\'s coffee pot.',
                    'Opening: I let a ball of clay fall. "What have we just heard? This is how my [[uncle|aunt]] tests whether clay is good."',
                    'Opening: "Who of you can name a woman who won a marathon?"',
                    'Opening: a sound from my telephone: bees. "Are you afraid now, or hungry?"',
                    'Opening: I write 13 on the board. "This is how many months there are in our year. Why?"',
                ], 'chose an opening that makes people curious', [
                    ['Opening: "Good morning. My topic today is coffee."', 1, 'this is polite, but nobody becomes curious. Begin with a question or a small story.'],
                ]],
                ['Main points', 4, [
                    "1. Where coffee comes from: Kaffa\n2. The three cups of the ceremony\n3. What happens in the conversation meanwhile",
                    "1. Finding and cleaning the clay\n2. Shaping a jar without a wheel\n3. Why a clay jar keeps water cool",
                    "1. Running to school: how it often begins\n2. A training day in Bekoji\n3. What runners do when their career is over",
                    "1. How a traditional hive is made\n2. What bees do for the coffee plants\n3. How honey is taken without hurting the bees",
                    "1. Twelve months of thirty days\n2. The small month, Pagume\n3. Why the new year begins in September",
                ], 'limited yourself to three points that belong together', [
                    ["History, plants, trade, prices, health, ceremony, types, countries", 1, 'eight points do not fit into three minutes. Choose the three that you like most.'],
                    ["1. Where coffee comes from\n2. The ceremony", 3, 'clear and possible. Add a few key words to each point, so that you do not lose the thread.'],
                ]],
                ['Ending', 3, [
                    'Ending: back to the pot. "It is [[60|70|45]] years old, and it has heard more stories than I have."',
                    'Ending: I show a finished cup. "It began as the ball that you heard falling."',
                    'Ending: "Next time you run for the bus, remember that somebody may be watching for a champion."',
                    'Ending: everyone gets a drop of honey. "For this drop a bee flew about [[a hundred|two hundred]] flowers."',
                    'Ending: "So if anybody asks how old you are, ask first: in which calendar?"',
                ], 'came back to the opening at the end', [
                    ['Ending: "Thank you for your attention."', 1, 'thank them, but first say what they should remember.'],
                ]],
            ], 'Practise your talk in front of a mirror or with your family and measure the time.'],
        ],
        9 => [
            'name' => 'Reports',
            'about' => 'Writing about facts, without your own opinion.',
            'lessons' => [
                ['Writing a report', <<<'T'
                    A report tells what happened, for somebody who was not there. It answers six questions: **who, what, when, where, why** and **how**.

                    > On Tuesday at about ten o'clock a tree fell on the fence of the school garden. Nobody was hurt. The caretaker, Mr Kebede, closed the gate and called the city office. The strong wind of the night before had probably loosened the roots.

                    # The passive
                    In reports the action is often more important than the person.

                    > Somebody closed the gate. → The gate **was closed**.

                    Form it with "be" and the participle. Keep opinions out: not "a terrible accident" but what really happened.
                    T],
            ],
            'homework' => ['A report about an event at school', 'Write a report of 120 to 150 words about something that happened at school this month. Answer the six questions and use the passive at least twice.', 10],
        ],
        10 => [
            'name' => 'Poems and proverbs',
            'about' => 'Much meaning in few words.',
            'lessons' => [
                ['Pictures in words', <<<'T'
                    A **simile** compares with like or as: "The night was as dark as coffee." A **metaphor** leaves the like out: "The night was a cup of coffee."

                    # Proverbs
                    An Ethiopian proverb says: "When spider webs unite, they can tie up a lion." It speaks of spiders and means people. What seems weak alone becomes strong together.

                    To explain a proverb, answer two questions:

                    1. What does the picture show?
                    2. Where in life is it true?

                    # Sound
                    Poems are made for the ear. Read a poem aloud twice before you say anything about its meaning, and listen for repeated sounds, a steady beat, and the place where the beat breaks.
                    T],
            ],
        ],
    ],
    'quizzes' => [
        'first' => ['Quiz 1: tenses and main ideas', [
            ['mc', 'While I ___ home, I met my teacher.', 'was walking', ['walked', 'am walking', 'have walked'], 'The long action in the background takes the past continuous.'],
            ['sa', 'Write the simple past of "bring".', ['brought'], 'bringed', 'bring – brought – brought'],
            ['tf', 'The main idea of a paragraph always stands in the first sentence.', false, 'Often it does, but it can also stand at the end.'],
            ['mc', 'When we arrived, the film ___ already.', 'had started', ['has started', 'starts', 'was start'], 'It started before we arrived: past perfect.'],
            ['mc', '"The path was so steep that we climbed on our hands and knees." What is steep?', 'rising sharply', ['very long', 'wet', 'narrow'], 'The climbing explains the word.'],
        ]],
        'exam' => ['Mid-semester examination', [
            ['mc', 'Which is the best topic sentence?', 'Our market is the heart of the town.', ['There are tomatoes.', 'I will write about a market.', 'Yesterday was Saturday.'], 'It names the topic and says something about it.'],
            ['mc', '___ it was raining, we played outside.', 'Although', ['Because', 'So', 'But'], 'It shows a contrast.'],
            ['sa', 'Write the simple past of "teach".', ['taught'], 'teached', 'teach – taught – taught'],
            ['mc', 'Which ending fits a letter that begins "Dear Sir or Madam"?', 'Yours faithfully', ['Yours sincerely', 'Love', 'See you'], 'Sincerely is for people whose name you know.'],
            ['mc', 'The boy ___ bicycle was stolen went to the police.', 'whose', ['who', 'which', 'who his'], 'Whose shows possession.'],
            ['tf', '"Although I was tired, but I finished" is correct.', false, 'Only one joining word is needed.'],
            ['mc', 'Which sentence shows a feeling without naming it?', 'She read the letter again and again.', ['She was happy.', 'She was very, very happy.', 'Her happiness was great.'], 'We see it from what she does.'],
            ['mc', 'Which sentence is formal?', 'I would like to ask for some information.', ["I'd love some info.", 'Hey, tell me more!', 'Gimme the details.'], 'No short forms and a polite request.'],
            ['sa', 'Complete with one word: This is the house ___ I was born.', ['where'], 'which', 'Where is used for places.'],
            ['tf', 'A detail supports the main idea of a paragraph.', true, 'Examples, reasons and numbers are details.'],
        ]],
        'second' => ['Quiz 2: reading closely', [
            ['mc', '"I had not touched the money." Which narrator is this?', 'first person', ['third person', 'no narrator', 'the writer in person'], 'The word I shows it.'],
            ['mc', 'To infer means', 'to find out what is not said directly', ['to copy a sentence', 'to translate', 'to read aloud'], 'We read between the lines.'],
            ['tf', 'The narrator is always the same person as the writer.', false, 'The narrator is invented too.'],
            ['mc', 'Which of these is a fact?', 'The library closes at four.', ['The library closes too early.', 'The library is boring.', 'Libraries are the best places.'], 'We can check it.'],
            ['sa', 'What do we call the place and time of a story?', ['setting', 'the setting'], 'narrator', 'The setting.'],
        ]],
        'next' => ['Quiz 3: opinions and talks', [
            ['mc', 'Which words introduce an answer to the other side?', 'It is true that … However, …', ['Everybody knows …', 'Firstly, …', 'Once upon a time …'], 'They name the point and then answer it.'],
            ['tf', 'In a talk it is best to read whole sentences from a paper.', false, 'Key words let you look at the listeners.'],
            ['mc', 'Which is correct?', 'We have a lot of homework.', ['We have many homeworks.', 'We have a homeworks.', 'We have much homeworks.'], 'Homework has no plural.'],
            ['sa', 'Complete with one word: For ___, my cousin studies on Sundays.', ['example', 'instance'], 'exemple', 'For example / for instance.'],
        ]],
    ],
    'announcements' => [
        ['w1', 'Welcome to Grade 9 English', "We read, write and speak in every lesson. Mistakes are welcome: somebody who makes none is trying nothing new.\n\nPlease get a small book for new words. Five words a day are more than eight hundred in a school year.", ''],
        ['w5', 'Mid-semester examination: what to revise', "The examination is next week and covers weeks 1 to 5: main ideas, past tenses, paragraphs, letters and descriptions.\n\nThere will be no essay in it. Read your returned homework again; most questions are about mistakes that many of you made.", ''],
        ['-3', 'Your essays: use the comments', "Many of your essays have strong ideas. Where I have returned one for revision, I have written what to change. Please do not begin again from the start: improve the paragraph that I mention.", ''],
        ['0', 'The quiz on opinions and talks is open', "You can take it on any day this week. It takes about ten minutes, and you have one attempt. Read the lesson on answering the other side first.", ''],
    ],
    'threads' => [
        ['student001', ['t', -2, 15, "{name}, I have returned your essay. Your two reasons are convincing. Please add what somebody with the other opinion would say, and answer it. Three or four sentences are enough."], ['s', -2, 18, "Thank you. Should I put it before or after my reasons?"], ['t', -1, 8, "After your reasons and before the conclusion. Begin with \"It is true that\"."]],
        ['student031', ['s', -35, 19, "Can I write about a place that does not exist any more?"], ['t', -35, 20, "Yes, and this may become a very strong text. Use the past tense all the way through."]],
        ['student018', ['t', -5, 14, "{name}, would you read your description of your neighbour aloud in our next lesson? The class could learn a lot from the way you begin."], ['s', -5, 17, "I am a little nervous, but yes."]],
    ],
];
